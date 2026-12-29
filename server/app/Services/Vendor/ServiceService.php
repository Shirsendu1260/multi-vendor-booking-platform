<?php

namespace App\Services\Vendor;

use App\BookingStatusEnum;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Slot;
use App\Models\VendorProfile;
use App\ServiceCategoryEnum;
use App\SlotStatusEnum;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ServiceService {
    public function listOwn(array $filters): LengthAwarePaginator {
        $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();

        $query = Service::where('fk_vendor_profile_id', $vendorProfile->id);

        // Include soft-deleted services only when with_trashed=1 is sent.
        if($filters['with_trashed'] ?? false) {
            $query->withTrashed();
        }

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

        return $query->latest()->paginate(config('pagination.max_paginated_data_count'));
    }

    public function viewOwn(Service $service, bool $withTrashed): Service {
        $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();

        // Error will be thrown, if the service does not belong to the vendor
        Service::ensureOwnedService($service, $vendorProfile);

        // If with_trashed is not provided, don't show the trashed service
        if($service->trashed() && !$withTrashed) {
            throw new NotFoundHttpException(__('general.not_found'));
        }

        return $service;
    }

    public function create(array $data): Service {
        $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();

        $service = new Service();
        $service->fk_vendor_profile_id = $vendorProfile->id;
        $service->title = $data['title'];
        $service->description = $data['description'];
        $service->category = ServiceCategoryEnum::from($data['category']);
        $service->location = $data['location'];
        $service->price_per_slot = $data['price_per_slot'];
        $service->is_active = true;
        $service->save();

        // Refresh to fetch the DB-generated uuid.
        return $service->fresh();
    }

    public function update(Service $service, array $data): Service {
        $service = $this->viewOwn($service, false);

        if(isset($data['title'])) {
            $service->title = $data['title'];
        }
        if(isset($data['description'])) {
            $service->description = $data['description'];
        }
        if(isset($data['category'])) {
            $service->category = ServiceCategoryEnum::from($data['category']);
        }
        if(isset($data['location'])) {
            $service->location = $data['location'];
        }
        if(isset($data['price_per_slot'])) {
            $service->price_per_slot = $data['price_per_slot'];
        }

        $service->save();

        return $service;
    }

    public function toggleActive(Service $service, bool $isActive): Service {
        $service = $this->viewOwn($service, false);
        $service->is_active = $isActive;
        $service->save();
        return $service;
    }

    public function delete(Service $service): void {
        DB::beginTransaction();

        try {
            // Lock the service first, then its slots.
            $lockedService = Service::withTrashed()
                ->where('id', $service->id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null || $lockedService->trashed()) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
        
            // Error will be thrown, if the service does not belong to the vendor
            Service::ensureOwnedService($lockedService, $vendorProfile);

            $slots = Slot::where('fk_service_id', $lockedService->id)->lockForUpdate()->get();

            $slotIds = [];
            $hasBookedSlot = false;
            foreach($slots as $slot) {
                array_push($slotIds, $slot->id);
                if($slot->status === SlotStatusEnum::BOOKED) {
                    $hasBookedSlot = true;
                }
            }

            $hasActiveBooking = false;
            if(!empty($slotIds)) {
                $activeBookingStatuses = [
                    BookingStatusEnum::PENDING->value,
                    BookingStatusEnum::CONFIRMED->value,
                    BookingStatusEnum::DISPUTED->value
                ];
                $hasActiveBooking = Booking::whereIn('fk_slot_id', $slotIds)
                    ->whereIn('status', $activeBookingStatuses)
                    ->exists();
            }

            if($hasBookedSlot || $hasActiveBooking) {
                throw new ConflictHttpException(__('service.cannot_delete_has_active_bookings'));
            }

            // Keep slots in place so restoring the service later brings access to the slots back.
            $lockedService->delete();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function restore(Service $service): void {
        DB::beginTransaction();

        try {
            $lockedService = Service::withTrashed()
                ->where('id', $service->id)
                ->lockForUpdate()
                ->first();

            if($lockedService === null) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            $vendorProfile = VendorProfile::getAuthenticatedVendorProfile();
        
            // Error will be thrown, if the service does not belong to the vendor
            Service::ensureOwnedService($lockedService, $vendorProfile);

            // To restore a service, it needs to soft-deleted first
            if(!$lockedService->trashed()) {
                throw new ConflictHttpException(__('service.service_not_deleted'));
            }

            // Slots were left untouched on delete, so restoring the service restores access to them.
            $lockedService->restore();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
