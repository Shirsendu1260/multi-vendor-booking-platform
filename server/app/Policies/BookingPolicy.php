<?php

namespace App\Policies;

use App\BookingStatusEnum;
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

    /**
     * Determine whether the user can pay for a booking.
     */
    public function pay(User $user, Booking $booking): bool
    {
        // Only the customer who owns the booking can pay it.
        if($booking->fk_customer_id !== $user->id) {
            return false;
        }

        // Only pending bookings can be paid.
        return $booking->status === BookingStatusEnum::PENDING;
    }
}
