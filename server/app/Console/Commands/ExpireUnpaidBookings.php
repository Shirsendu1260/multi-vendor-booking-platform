<?php

namespace App\Console\Commands;

use App\Services\Booking\BookingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:expire-unpaid-bookings')]
#[Description('Cancels unpaid bookings and frees the slot.')]
class ExpireUnpaidBookings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // A slot is marked 'booked' before payment. If the customer never pays, slot stays 'booked', cancel the booking
        // and make the slot 'available' again. Example: booked at 10 AM, unpaid even after 12 hours -> cancelled.

        // TODO (Stripe): cancel the Stripe payment after the DB transaction commits, outside the lock.
        // Example: A books at 10:00, we cancel at 10:15 and free the slot, then tell Stripe. If Stripe
        // is slow, B can already book the slot. If Stripe fails, log it; the booking stays cancelled.

        // TODO (Stripe webhook): a payment may succeed after the booking has expired.
        // Check the booking status before confirming payment. If already 'cancelled', do not confirm it:
        // - money on hold -> release it
        // - money captured -> refund it
        // Stripe can resend events, so handle each event only once.
        // Example: A pays at 10:14:59, we cancel at 10:15, B books at 10:16. A's webhook sees booking 'cancelled'
        // and refunds A. A duplicate event is ignored.

        $bookingsCount = BookingService::expireUnpaidBookings();
        $this->info('Unpaid bookings expired: ' . $bookingsCount);
        return self::SUCCESS;
    }
}
