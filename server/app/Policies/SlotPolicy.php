<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\Slot;
use App\Models\User;
use App\SlotStatusEnum;
use App\VendorProfileApprovalStatusEnum;

// use Illuminate\Auth\Access\Response;

class SlotPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user, Service $service): bool
    {
        // Anyone can view the slots, but only one service's slots per request.
        // The service fetches them through $service->slots(), not all slots.
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Slot $slot): bool
    {
        // Anyone can view a slot.
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Service $service): bool
    {
        // service must belong to this vendor, and vendor must be approved
        return $service->vendorProfile?->fk_vendor_id === $user->id
            && $service->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Slot $slot): bool
    {
        // only a booked slot is locked; available and blocked slots can still be edited
        return $slot->status !== SlotStatusEnum::BOOKED
            && $slot->service?->vendorProfile?->fk_vendor_id === $user->id
            && $slot->service?->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Slot $slot): bool
    {
        // only a booked slot is locked; available and blocked slots can still be deleted
        return $slot->status !== SlotStatusEnum::BOOKED
            && $slot->service?->vendorProfile?->fk_vendor_id === $user->id
            && $slot->service?->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Slot $slot): bool
    {
        // same rule as update/delete: restoring is fine unless the slot is booked
        return $slot->status !== SlotStatusEnum::BOOKED
            && $slot->service?->vendorProfile?->fk_vendor_id === $user->id
            && $slot->service?->vendorProfile?->approval_status === VendorProfileApprovalStatusEnum::APPROVED;
    }

    // /**
    //  * Determine whether the user can permanently delete the model.
    //  */
    // public function forceDelete(User $user, Slot $slot): bool
    // {
    //     return false;
    // }
}
