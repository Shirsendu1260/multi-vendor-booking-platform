<?php

namespace App\Console\Commands;

use App\Models\Slot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:block-past-slots')]
#[Description('Closes available slots whose time has passed.')]
class BlockPastSlots extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $blockedSlots = Slot::blockPastSlots();
        $this->info('Slot blocked successfully: ' . $blockedSlots);
        return self::SUCCESS; // explicit return value
    }
}
