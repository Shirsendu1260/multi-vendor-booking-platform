<?php

use App\Console\Commands\BlockPastSlots;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs every day at 4 AM. Cron expression: 0 4 * * *
Schedule::command(BlockPastSlots::class)
    ->dailyAt('04:00')
    ->withoutOverlapping(); // Skip if the previous run is still running.
