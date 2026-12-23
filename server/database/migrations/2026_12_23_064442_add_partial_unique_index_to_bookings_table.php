<?php

use App\BookingStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Drop the old plain unique constraint Laravel's ->unique() created.
            $table->dropUnique('bookings_fk_slot_id_unique');
        });

        // Partial unique index on bookings.fk_slot_id.
        //
        // A plain unique() on fk_slot_id would block a slot from EVER being booked
        // again once any booking row existed for it, even cancelled or refunded
        // ones. That's wrong. Once a booking is cancelled or refunded, the slot
        // should be bookable again.
        //
        // I'm not using "WHERE deleted_at IS NULL" alone because cancel/refund
        // here is a status change, not a soft delete. Soft delete is only for
        // actually removing bad records (like an admin cleanup), not for normal
        // booking lifecycle. So a cancelled or refunded booking row stays in the
        // table with deleted_at still NULL. If I only checked deleted_at, that
        // row would still count as "active" and keep blocking the slot. So I'm
        // excluding those statuses directly too.
        //
        // Cases this needs to handle:
        // 1. Normal active booking (pending/confirmed/completed/disputed)
        //    -> counted as active, blocks a second booking on the same slot.
        // 2. Booking cancelled (status = cancelled, deleted_at still NULL)
        //    -> excluded because of status, slot can be booked again.
        // 3. Booking refunded (status = refunded, deleted_at still NULL)
        //    -> excluded because of status, slot can be booked again.
        // 4. Booking actually soft deleted (deleted_at set), any status
        //    -> excluded because of deleted_at, slot can be booked again.
        // 5. Two active bookings somehow both get inserted for the same slot
        //    -> DB rejects the second insert here. This is just a safety-net,
        //    shouldn't really happen if the lockForUpdate() in the booking
        //    creation flow is working right.
        DB::statement("
            CREATE UNIQUE INDEX bookings_fk_slot_id_unique_active
            ON bookings (fk_slot_id)
            WHERE deleted_at IS NULL
            AND status NOT IN ('" . BookingStatusEnum::CANCELLED->value . "', '" . BookingStatusEnum::REFUNDED->value . "')
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            DB::statement('DROP INDEX IF EXISTS bookings_fk_slot_id_unique_active');
            Schema::table('bookings', function ($table) {
                $table->unique('fk_slot_id');
            });
        });
    }
};
