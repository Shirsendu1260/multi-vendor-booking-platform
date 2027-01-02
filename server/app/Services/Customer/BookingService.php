<?php

namespace App\Services\Customer;

use App\BookingStatusEnum;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Slot;
use App\SlotStatusEnum;
use App\VendorProfileApprovalStatusEnum;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class BookingService {
    public function create(array $data): Booking {
        $slot_uuid = $data['slot_uuid'];
        $now = Carbon::now();

        // Get slot details before transaction
        $slot = Slot::where('uuid', $slot_uuid)->firstOrFail();

        DB::beginTransaction();

        try {
            // Lock the rows
            $lockedService = Service::where('id', $slot->fk_service_id)->lockForUpdate()->first();
            $lockedSlot = Slot::where('id', $slot->id)->lockForUpdate()->first();

            // Recheck because before reaching this line service and slot could be modified
            // Check if service exists, is active, and belongs to an approved vendor
            if($lockedService === null || !$lockedService->is_active) {
                throw new ConflictHttpException(__('booking.service_not_available'));
            }

            $vendorProfile = $lockedService->vendorProfile;
            if($vendorProfile === null || $vendorProfile->approval_status !== VendorProfileApprovalStatusEnum::APPROVED) {
                throw new ConflictHttpException(__('booking.service_not_available'));
            }

            // Check if slot exists and is available. Soft-deleted slots are already excluded by the query.
            if($lockedSlot === null || $lockedSlot->status !== SlotStatusEnum::AVAILABLE) {
                throw new ConflictHttpException(__('booking.slot_not_available'));
            }

            // Check if slot's start time has passed or not. At exact start time, it counts as started.
            if($lockedSlot->start_time <= $now) {
                throw new ConflictHttpException(__('booking.slot_already_started'));
            }

            // Everything is fine, now set slot as booked
            $lockedSlot->status = SlotStatusEnum::BOOKED;

            // Create booking for the slot
            $booking = new Booking();
            $booking->fk_slot_id = $lockedSlot->id;
            $booking->fk_customer_id = Auth::id(); // customer's ID
            $booking->status = BookingStatusEnum::PENDING;
            $booking->amount = $lockedService->price_per_slot; // snapshot of service's price

            // Save to DB
            $lockedSlot->save();
            $booking->save();

            DB::commit();

            // Load the slot relation so BookingResource includes slot details.
            return $booking->fresh('slot');
        }
        catch(Throwable $e) {
            DB::rollBack();

            // The partial unique index is the final safety net in DB. If two active bookings somehow hit the DB, 
            // PostgreSQL throws a unique violation (23505), which currently becomes a 500. If it is a QueryException 
            // with SQLSTATE 23505, throw.
            if($e instanceof QueryException && (string) $e->getCode() === '23505') {
                throw new ConflictHttpException(__('booking.slot_not_available'));
            }

            throw $e;
        }
    }
}
