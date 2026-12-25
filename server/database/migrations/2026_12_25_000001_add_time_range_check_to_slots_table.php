<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // end_time must always be later than start_time.
        DB::statement('ALTER TABLE slots ADD CONSTRAINT slots_time_range_check CHECK (end_time > start_time)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the constraint if it exists, so rollback is always safe.
        DB::statement('ALTER TABLE slots DROP CONSTRAINT IF EXISTS slots_time_range_check');
    }
};
