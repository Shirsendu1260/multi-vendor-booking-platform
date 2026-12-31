<?php

use App\Console\Commands\BlockPastSlots;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs every 8 hours
Schedule::command(BlockPastSlots::class)
    ->cron('0 */8 * * *')
    ->withoutOverlapping(); // Skip if the previous run is still running.
