<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\UserRoleEnum;
use App\VendorProfileApprovalStatusEnum;
// use Illuminate\Auth\Access\Response;

class ServicePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Anyone can view services; listing active services is handled in the service.
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Service $service): bool
    {
        // Anyone can view a service; public detail should only show active services.
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only approved vendors exist with the vendor role.
        return $user->role === UserRoleEnum::VENDOR;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Service $service): bool
    {
        // service must belong to vendor, vendor must be approved
        return $service->vendorProfile?->fk_vendor_id === $user->id
            && $service->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    // Determine whether the user can toggle the service's active status.
    public function toggleActive(User $user, Service $service): bool {
        // service must belong to vendor, vendor must be approved
        return $service->vendorProfile?->fk_vendor_id === $user->id
            && $service->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Service $service): bool
    {
        // service must belong to vendor, vendor must be approved
        return $service->vendorProfile?->fk_vendor_id === $user->id
            && $service->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Service $service): bool
    {
        // service must belong to vendor, vendor must be approved
        return $service->vendorProfile?->fk_vendor_id === $user->id
            && $service->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    // /**
    //  * Determine whether the user can permanently delete the model.
    //  */
    // public function forceDelete(User $user, Service $service): bool
    // {
    //     return false;
    // }
}
