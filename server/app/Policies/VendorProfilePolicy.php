<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorProfile;
use App\UserRoleEnum;
// use Illuminate\Auth\Access\Response;

class VendorProfilePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Only both admins can view the list of vendor profiles
        // $user->role is already cast to UserRoleEnum in User model, so no ->value string comparison needed
        return in_array($user->role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN]);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, VendorProfile $vendorProfile): bool
    {
        $whichAdminsAreAllowed = [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN];
        $whichNonAdminsAreAllowed = [
            UserRoleEnum::CUSTOMER, // Customer who applied to become a vendor can view his/her vendor profile
            UserRoleEnum::VENDOR // Already approved vendor can view his/her vendor profile, vendors are always-approved
        ];

        // For CUSTOMER and VENDOR, who can only see their vendor profile
        $whoIsAllowed = $user->id === $vendorProfile->fk_vendor_id;

        // Allow the admin
        if(in_array($user->role, $whichAdminsAreAllowed)) return true;

        // Allow the non admin if it is his/her vendor profile
        if(in_array($user->role, $whichNonAdminsAreAllowed) && $whoIsAllowed) return true;
        
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, VendorProfile $vendorProfile): bool
    {
        // Only super admin can delete a vendor profile
        return $user->role === UserRoleEnum::SUPER_ADMIN;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, VendorProfile $vendorProfile): bool
    {
        // Only super admin can restore a vendor profile
        return $user->role === UserRoleEnum::SUPER_ADMIN;
    }

    public function apply(User $user): bool {
        // Only customer can apply to become a vendor
        return $user->role === UserRoleEnum::CUSTOMER;
    }

    public function approve(User $user, VendorProfile $vendorProfile): bool {
        // Only both admins can approve a vendor profile
        return in_array($user->role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN]);
    }

    public function reject(User $user, VendorProfile $vendorProfile): bool {
        // Only both admins can reject a vendor profile
        return in_array($user->role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN]);
    }

    // Determine whether the admin can see the private government ID document
    public function viewGovernmentId(User $user, VendorProfile $vendorProfile): bool {
        return in_array($user->role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::STAFF_ADMIN]);
    }
}
