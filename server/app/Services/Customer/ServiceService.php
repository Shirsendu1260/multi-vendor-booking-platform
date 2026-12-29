<?php

namespace App\Services\Customer;

use App\Models\Service;
use App\SlotStatusEnum;
use App\VendorProfileApprovalStatusEnum;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ServiceService {
    public function listPublic(array $filters): LengthAwarePaginator {
        // Query only active services and whose vendor profile is still approved.
        $query = Service::where('is_active', true)->whereHas('vendorProfile', function($query) {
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
        // date=2026-12-31 (no availability filter): show services that have at least one available slot on that day.
        // availability=available (no date filter): show services that have at least one available slot on any day.
        // availability=unavailable (no date filter): show services that have 0 available slots (all booked/blocked or no slots).
        // date=2026-12-31 + availability=unavailable: show services with no available slot on that day.
        // A slot counts for a date when its time range overlaps that whole day.
        // Example: slot 2026-12-31 22:00 to 2027-01-01 02:00 overlaps 2026-12-31.
        // We compare against 00:00 of the date and 00:00 of the next day: slot.start_time < next day 00:00 AND slot.end_time > date 00:00
        $date = $filters['date'] ?? null;
        $availability = $filters['availability'] ?? null;
        $dayStart = null;
        $dayEnd = null;

        if($date !== null) {
            $dayStart = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();
        }

        $matchingAvailableSlots = function($slotQuery) use ($dayStart, $dayEnd) {
            // Slots use SoftDeletes, so soft-deleted slots are already excluded here.
            $slotQuery->where('status', SlotStatusEnum::AVAILABLE->value);

            // Only limit the slot to one day when the date filter was sent.
            if($dayStart !== null) {
                $slotQuery->where('start_time', '<', $dayEnd->toDateTimeString())
                    ->where('end_time', '>', $dayStart->toDateTimeString());
            }
        };

        if($availability === 'unavailable') {
            // whereDoesntHave() = NOT EXISTS (no matching available slot).
            $query->whereDoesntHave('slots', $matchingAvailableSlots);
        }
        elseif($availability === 'available' || $date !== null) {
            // whereHas() = EXISTS (at least one matching available slot).
            // Sending date without availability also lands here, because a
            // customer searching for a date expects only bookable services.
            $query->whereHas('slots', $matchingAvailableSlots);
        }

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

        // Load only available slots, ordered by start_time.
        $service->load(['slots' => function($query) {
            $query->where('status', SlotStatusEnum::AVAILABLE->value)->orderBy('start_time');
        }]);

        return $service;
    }
}
