<?php

namespace App\Services\Customer;

use App\Models\Service;
use App\Models\Slot;
use App\SlotStatusEnum;
use App\VendorProfileApprovalStatusEnum;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ServiceService {
    public function listPublic(array $filters): LengthAwarePaginator {
        // Mark past available slots as blocked before showing the list.
        // The scheduled command handles leftovers when nobody opens the list.
        Slot::blockPastSlots();

        // Query only active services and whose vendor profile is still approved.
        $query = Service::where('is_active', true)->whereHas('vendorProfile', function($query) { // using 'vendorProfile' relation
            $query->where('approval_status', VendorProfileApprovalStatusEnum::APPROVED->value);
        });

        // If $filters['search'] is present, apply a grouped OR search.
        if(!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function($query) use ($search) {
                $query->where('title', 'ilike', '%'.$search.'%')
                    ->orWhere('description', 'ilike', '%'.$search.'%')
                    ->orWhere('category', 'ilike', '%'.$search.'%')
                    ->orWhere('location', 'ilike', '%'.$search.'%');
            });
        }

        // Exact category match, for example category=venue.
        if(!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        // Partial location match, for example location=kolkata matches 'Kolkata'.
        if(!empty($filters['location'])) {
            $query->where('location', 'ilike', '%'.$filters['location'].'%');
        }

        // Price based filtering.
        if(isset($filters['min_price'])) {
            $query->where('price_per_slot', '>=', $filters['min_price']);
        }
        if(isset($filters['max_price'])) {
            $query->where('price_per_slot', '<=', $filters['max_price']);
        }

        // Date and availability filtering both look at the service's slots.
        // Examples of what each filter means:
        // date=2026-12-31 (no availability filter): services with at least one available slot that day.
        // availability=available (no date): services with at least one available slot on any day.
        // availability=unavailable (no date): services with no available slots at all.
        // date=2026-12-31 + availability=unavailable: services that have slots that day, but none available.
        // A slot counts for a date when its time range overlaps that day.
        // Example: slot 2026-12-31 22:00 to 2027-01-01 02:00 overlaps 2026-12-31.
        $date = $filters['date'] ?? null;
        $availability = $filters['availability'] ?? null;
        $dayStart = null;
        $dayEnd = null;

        // Past slots can no longer be booked. Only count slots starting after now.
        $now = Carbon::now()->toDateTimeString();

        if($date !== null) {
            // Suppose user sends date = 2027-01-01.
            // We want slots that happen on 2027-01-01.
            // dayStart = 2027-01-01 00:00:00 (when Jan 1 starts)
            // dayEnd = 2027-01-02 00:00:00 (when Jan 2 starts) (actually the start of the next day)
            // A slot is on Jan 1 if:
            // 1. slot starts before Jan 2 starts (start_time < dayEnd)
            // 2. slot ends after Jan 1 starts (end_time > dayStart)
            // Slot A: Jan 1 10:00 to Jan 1 12:00 -> yes, both true.
            // Slot B: Jan 1 22:00 to Jan 2 02:00 -> yes, starts on Jan 1 and ends after.
            // Slot C: Jan 2 00:00 to Jan 2 02:00 -> no, it starts at Jan 2, not before.
            // addDay() gives Jan 2 00:00:00. With '<' (less than), a slot
            // starting exactly at Jan 2 00:00:00 is treated as next day.
            $dayStart = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
        }

        // How whereHas('slots', ...) works inside Laravel:
        // 1. It takes the slots query from the Service::slots() relationship.
        // 2. It adds the link: slots.fk_service_id = services.id.
        //    This means "slots that belong to the service we are checking now".
        // 3. It adds conditions, for example status = 'available'.
        // 4. It puts that slots query inside WHERE EXISTS (...).
        // 5. It does not select slots. It only asks: "does this find at least 1 slot?"
        // SQL:
        //   SELECT * FROM services
        //   WHERE EXISTS (
        //       SELECT * FROM slots
        //       WHERE slots.fk_service_id = services.id
        //         AND slots.status = 'available'
        //   )
        // How EXISTS runs, one service at a time:
        // - Read service id 3.
        // - Run the inside slots query for service id 3.
        // - Finds at least 1 slot -> EXISTS true -> service 3 returned.
        // - Finds 0 slots -> EXISTS false -> service 3 skipped.
        // - Then check the next service.
        // - If service 3 has 5 matching slots, it is still returned only once,
        //   because the result rows are services, not slots.
        // whereDoesntHave uses NOT EXISTS (opposite check):
        //   SELECT * FROM services
        //   WHERE NOT EXISTS (
        //       SELECT * FROM slots
        //       WHERE slots.fk_service_id = services.id
        //         AND slots.status = 'available'
        //   )
        // - Finds 1 or more slots -> NOT EXISTS false -> service skipped.
        // - Finds 0 slots -> NOT EXISTS true -> service returned.

        // Case 1: date + unavailable -> has slots that day, but no available slot that day.
        if($date !== null && $availability === 'unavailable') {
            // Has at least one slot that day (EXISTS slots on this date).
            $query->whereHas('slots', function($slotQuery) use ($dayStart, $dayEnd) {
                $slotQuery->where('start_time', '<', $dayEnd->toDateTimeString())
                    ->where('end_time', '>', $dayStart->toDateTimeString());
            });

            // Has no available slot that day (NOT EXISTS available slots on this date).
            $query->whereDoesntHave('slots', function($slotQuery) use ($dayStart, $dayEnd, $now) {
                $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value)
                    ->where('start_time', '>=', $now)
                    ->where('start_time', '<', $dayEnd->toDateTimeString())
                    ->where('end_time', '>', $dayStart->toDateTimeString());
            });
        }
        // Case 2: date -> has at least one available slot that day.
        elseif($date !== null) {
            // SQL: EXISTS (available slot where start_time < dayEnd AND end_time > dayStart)
            $query->whereHas('slots', function($slotQuery) use ($dayStart, $dayEnd, $now) {
                $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value)
                    ->where('start_time', '>=', $now)
                    ->where('start_time', '<', $dayEnd->toDateTimeString())
                    ->where('end_time', '>', $dayStart->toDateTimeString());
            });
        }
        // Case 3: available, no date -> has at least one available slot on any day.
        elseif($availability === 'available') {
            // SQL: EXISTS (available slot for this service)
            $query->whereHas('slots', function($slotQuery) use ($now) {
                $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value)
                    ->where('start_time', '>=', $now);
            });
        }
        // Case 4: unavailable, no date -> has no available slot at all.
        elseif($availability === 'unavailable') {
            // SQL: NOT EXISTS (available slot for this service)
            $query->whereDoesntHave('slots', function($slotQuery) use ($now) {
                $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value)
                    ->where('start_time', '>=', $now);
            });
        }

        // Count available slots for each service so the public list can show it.
        // Slot uses SoftDeletes, so soft-deleted slots are not counted.
        $query->withCount(['slots as available_slots_count' => function($slotQuery) use ($dayStart, $dayEnd, $now) {
            $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value)
                ->where('start_time', '>=', $now);

            // If a date filter is sent, count only slots on that date.
            if($dayStart !== null) {
                $slotQuery->where('start_time', '<', $dayEnd->toDateTimeString())
                    ->where('end_time', '>', $dayStart->toDateTimeString());
            }
        }]);

        // Order the results.
        return $query->latest()->paginate(config('pagination.max_paginated_data_count'));
    }

    public function viewPublic(Service $service): Service {
        // Return 404 when the service is inactive.
        if(!$service->is_active) {
            throw new NotFoundHttpException(__('service.service_not_found'));
        }

        // Return 404 when the service has no vendor profile or its vendor profile is not approved.
        $vendorProfile = $service->vendorProfile;
        if($vendorProfile === null || $vendorProfile->approval_status !== VendorProfileApprovalStatusEnum::APPROVED) {
            throw new NotFoundHttpException(__('service.service_has_no_vendor'));
        }

        // Load only future available slots, ordered by start_time.
        $now = Carbon::now()->toDateTimeString();
        $service->load(['slots' => function($query) use ($now) {
            $query->where('status', SlotStatusEnum::AVAILABLE->value)
                ->where('start_time', '>=', $now)
                ->orderBy('start_time');
        }]);

        return $service;
    }
}
