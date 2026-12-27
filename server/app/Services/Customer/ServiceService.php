<?php

namespace App\Services\Customer;

use App\Models\Service;
use App\SlotStatusEnum;
use App\VendorProfileApprovalStatusEnum;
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
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%');
            });
        }

        // Price based filtering.
        if(isset($filters['min_price'])) {
            $query->where('price_per_slot', '>=', $filters['min_price']);
        }
        if(isset($filters['max_price'])) {
            $query->where('price_per_slot', '<=', $filters['max_price']);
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
