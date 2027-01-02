<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\UserRoleEnum;

class BookingPolicy
{
    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only customers can create bookings.
        return $user->role === UserRoleEnum::CUSTOMER;
    }
}
