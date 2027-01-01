<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:complete-past-bookings')]
#[Description('Marks finished bookings as completed')]
class CompletePastBookings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // A confirmed booking becomes completed after its slot ends.
        // Example: a 5 PM to 6 PM booking becomes completed after 6 PM.

        $completedBookings = Booking::completePastBookings();
        $this->info("Bookings marked 'completed': " . $completedBookings);
        return self::SUCCESS;
    }
}
