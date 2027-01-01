<?php

use App\Console\Commands\BlockPastSlots;
use App\Console\Commands\CompletePastBookings;
use App\Console\Commands\ExpireUnpaidBookings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs every 12 hours
Schedule::command(BlockPastSlots::class)
    ->cron('0 */12 * * *') // 12 AM, 12 PM
    ->withoutOverlapping(); // Skip if the previous run is still running.

// Runs daily at 12:15 AM
Schedule::command(CompletePastBookings::class)
    ->cron('15 0 * * *')
    ->withoutOverlapping();

// Runs every 12 hours at 12:30 AM and 12:30 PM
Schedule::command(ExpireUnpaidBookings::class)
    ->cron('30 */12 * * *')
    ->withoutOverlapping();
