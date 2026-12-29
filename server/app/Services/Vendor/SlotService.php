<?php

namespace App\Services\Vendor;

use App\Models\Service;
use App\Models\Slot;
use App\Models\VendorProfile;
use App\SlotStatusEnum;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class SlotService {
    // Check whether another slot of this service overlaps the given time range.
    // Two time ranges overlap when BOTH of these are true:
    // 1. existing start_time < new end_time
    // 2. existing end_time > new start_time
    // Why this formula works:
    // Think of the existing slot as [existing start, existing end) and the new slot
    // as [new start, new end). They overlap if the existing slot starts before the
    // new one ends AND the existing slot ends after the new one starts.
    // Example 1 - overlap:
    // Existing slot: 10:00 - 12:00
    // New slot:      11:00 - 13:00
    // existing start 10:00 < new end 13:00 -> true
    // existing end   12:00 > new start 11:00 -> true
    // Both true, so they overlap on 11:00 - 12:00 -> reject with 409 Conflict.
    // Example 2 - new slot is completely inside existing slot:
    // Existing slot: 10:00 - 14:00
    // New slot:      11:00 - 12:00
    // 10:00 < 12:00 -> true, 14:00 > 11:00 -> true -> overlap -> reject.
    // Example 3 - new slot completely covers existing slot:
    // Existing slot: 11:00 - 12:00
    // New slot:      10:00 - 13:00
    // 11:00 < 13:00 -> true, 12:00 > 10:00 -> true -> overlap -> reject.
    // Example 4 - touching endpoints, NOT an overlap:
    // Existing slot: 10:00 - 11:00
    // New slot:      11:00 - 12:00
    // 10:00 < 12:00 -> true, 11:00 > 11:00 -> false (equal is not greater)
    // Only one condition is true, so they do NOT overlap -> allowed.
    // Slot uses SoftDeletes, so this normal query automatically ignores soft-deleted slots.
    // When a slot is deleted, its time range no longer blocks new slots.
    private function ensureNoOverlap(int $serviceId, string $startTime, string $endTime, ?int $ignoreSlotId = null): void {
        $query = Slot::where('fk_service_id', $serviceId)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        // When editing an existing slot, don't compare it with itself.
        // Example: updating slot #5's end_time from 12:00 to 13:00 must only
        // compare it against slots OTHER than #5.
        if($ignoreSlotId !== null) {
            $query->where('id', '!=', $ignoreSlotId);
        }

        if($query->exists()) {
            throw new ConflictHttpException(__('slot.overlap'));
        }
    }

    // Vendor slot list for one service, including all statuses.
    public function listForService(Service $service): LengthAwarePaginator {
        // Always start from the service's slots relation so slots stay scoped to this service.
        // The service relation is needed by SlotResource.
        return $service->slots()
            ->with('service')
            ->orderBy('start_time')
            ->paginate(config('pagination.max_paginated_data_count'));
    }

    public function create(Service $service, array $data): Slot {
        DB::beginTransaction();

        try {
            // lockForUpdate() adds "FOR UPDATE" to the SELECT. It locks the service row
            // until this transaction commits or rolls back.
            // Imagine two requests creating overlapping slots for the same service at
            // the same time. Without a lock:
            // Request A -> checks overlap (none) -> inserts 10:00-11:00
            // Request B -> checks overlap (none yet) -> inserts 10:30-11:30
            // Both pass the check and both rows are saved.
            // With the service row lock:
            // Request A locks the service first and creates its slot.
            // Request B waits on that lock until A commits.
            // Then B runs the overlap check and sees A's slot -> rejected by ensureNoOverlap().
            // withTrashed() lets us find the row even if it was soft-deleted, so we can
            // treat a deleted service as not found instead of silently adding a slot to it.
            $lockedService = Service::withTrashed()
                ->where('id', $service->id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null || $lockedService->trashed()) {
                throw new NotFoundHttpException(__('service.service_not_found'));
            }

            // Never trust only the route binding/policy outside the transaction.
            // Re-check that this service belongs to the logged-in vendor.
            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
            Service::ensureOwnedService($lockedService, $vendorProfile);

            // Runs while the service row is locked, so no other slot write for this
            // service can happen in between this check and the INSERT below.
            $this->ensureNoOverlap($lockedService->id, $data['start_time'], $data['end_time']);

            $slot = new Slot();
            $slot->fk_service_id = $lockedService->id;
            $slot->start_time = $data['start_time'];
            $slot->end_time = $data['end_time'];
            $slot->status = SlotStatusEnum::AVAILABLE;
            $slot->save();

            // Commit makes the new slot permanent and releases the row locks.
            DB::commit();
        }
        catch(Throwable $e) {
            // Any error rolls back the transaction and releases the locks before
            // re-throwing, so Laravel's exception handler returns the proper response.
            DB::rollBack();
            throw $e;
        }

        // Refresh to fetch the DB-generated uuid and load the service relation.
        return $slot->fresh('service');
    }

    public function update(Slot $slot, array $data): Slot {
        DB::beginTransaction();

        try {
            // Lock order matters: always lock the parent service row first, then the slot
            // row. create(), update(), delete(), restore(), service delete and later
            // booking creation should all use this same order. If two transactions lock
            // the same rows in opposite orders (A locks service then slot, B locks slot
            // then service), both can wait forever -> that is a deadlock.
            $lockedService = Service::withTrashed()
                ->where('id', $slot->fk_service_id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null || $lockedService->trashed()) {
                throw new NotFoundHttpException(__('service.service_not_found'));
            }

            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
            Service::ensureOwnedService($lockedService, $vendorProfile);

            // Re-fetch the slot under a lock.
            $lockedSlot = Slot::where('id', $slot->id)->lockForUpdate()->first();

            if($lockedSlot === null) {
                throw new NotFoundHttpException(__('slot.slot_not_found'));
            }

            // Policy checked 'not booked' before the controller ran, but a booking could
            // have happened in the small gap before we got this lock. Re-check the fresh
            // locked row so a booked slot can never be edited.
            if($lockedSlot->status === SlotStatusEnum::BOOKED) {
                throw new ConflictHttpException(__('slot.booked_locked'));
            }

            // Use the incoming times when present, otherwise keep the existing ones.
            // Example: existing slot is 10:00-12:00.
            // - PATCH only end_time = "13:00":
            // startTime stays 10:00, endTime becomes 13:00 -> overlap check 10:00-13:00.
            // - PATCH only start_time = "09:00":
            // startTime becomes 09:00, endTime stays 12:00 -> overlap check 09:00-12:00.
            // - PATCH only status = "blocked":
            // timesChanged stays false, so no overlap check is needed.
            $startTime = $lockedSlot->start_time->toDateTimeString();
            $endTime = $lockedSlot->end_time->toDateTimeString();
            $timesChanged = false;

            if(isset($data['start_time'])) {
                $startTime = $data['start_time'];
                $timesChanged = true;
            }
            if(isset($data['end_time'])) {
                $endTime = $data['end_time'];
                $timesChanged = true;
            }

            // Check again against the new range, ignoring this slot's own row.
            if($timesChanged) {
                $this->ensureNoOverlap($lockedService->id, $startTime, $endTime, $lockedSlot->id);
            }

            if(isset($data['start_time'])) {
                $lockedSlot->start_time = $data['start_time'];
            }
            if(isset($data['end_time'])) {
                $lockedSlot->end_time = $data['end_time'];
            }
            if(isset($data['status'])) {
                $lockedSlot->status = SlotStatusEnum::from($data['status']);
            }

            $lockedSlot->save();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $lockedSlot->fresh('service');
    }

    public function delete(Slot $slot): void {
        // Soft delete only sets deleted_at; the row stays in the database.
        // Because of this, the same time range can be reused by a new slot later
        // (normal Slot queries ignore soft-deleted rows), and restore() can bring
        // the original row back.
        DB::beginTransaction();

        try {
            // Lock the parent service first, then the slot.
            $lockedService = Service::withTrashed()
                ->where('id', $slot->fk_service_id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null || $lockedService->trashed()) {
                throw new NotFoundHttpException(__('service.service_not_found'));
            }

            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
            Service::ensureOwnedService($lockedService, $vendorProfile);

            // Fetch fresh row under lock.
            $lockedSlot = Slot::where('id', $slot->id)->lockForUpdate()->first();

            if($lockedSlot === null) {
                throw new NotFoundHttpException(__('slot.slot_not_found'));
            }

            // Policy checked 'not booked' before the controller ran, but a booking could
            // have happened in the small gap before we got this lock. Re-check the fresh
            // locked row so a booked slot can never be soft-deleted.
            if($lockedSlot->status === SlotStatusEnum::BOOKED) {
                throw new ConflictHttpException(__('slot.booked_locked'));
            }

            $lockedSlot->delete();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function restore(Slot $slot): void {
        DB::beginTransaction();

        try {
            $lockedService = Service::withTrashed()
                ->where('id', $slot->fk_service_id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null || $lockedService->trashed()) {
                throw new NotFoundHttpException(__('service.service_not_found'));
            }

            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
            Service::ensureOwnedService($lockedService, $vendorProfile);

            // The slot is already soft-deleted at this point, and normal queries hide
            // soft-deleted rows. withTrashed() includes it so we can find and lock it.
            $lockedSlot = Slot::withTrashed()->where('id', $slot->id)->lockForUpdate()->first();

            if($lockedSlot === null) {
                throw new NotFoundHttpException(__('slot.slot_not_found'));
            }

            // Nothing to restore if the slot is already active.
            if(!$lockedSlot->trashed()) {
                throw new ConflictHttpException(__('slot.slot_not_deleted'));
            }

            if($lockedSlot->status === SlotStatusEnum::BOOKED) {
                throw new ConflictHttpException(__('slot.booked_locked'));
            }

            // Why re-check overlap on restore?
            // Example:
            // 1. Slot A (10:00-12:00) is created, then deleted.
            // 2. While A is deleted, vendor creates Slot B (11:00-13:00).
            // This is allowed because deleted Slot A is ignored by ensureNoOverlap() during creation.
            // 3. Vendor tries to restore Slot A. If we just restore it, A (10:00-12:00)
            // and B (11:00-13:00) would both exist and overlap on 11:00-12:00.
            // So we run the overlap check again, ignoring Slot A itself, before restoring.
            $this->ensureNoOverlap(
                $lockedService->id,
                $lockedSlot->start_time->toDateTimeString(),
                $lockedSlot->end_time->toDateTimeString(),
                $lockedSlot->id
            );

            $lockedSlot->restore();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
