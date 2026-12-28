<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // In the database, an index helps when a query filters (WHERE), joins
        // (JOIN), or sorts (ORDER BY) on that column. Without an index, Postgres
        // has to check every row in the table.
        // Why not index every column?
        // Index makes reads faster, but makes writes (INSERT/UPDATE/DELETE)
        // slower because every write must update the index too. Index also uses
        // disk space. So we add only the indexes our common queries need.
        // MySQL automatically adds an index for FK columns, but
        // Postgres does not. That is why some fk_* columns are inside the indexes below.

        Schema::table('services', function (Blueprint $table) {
            // This index is for the public service list with filters.
            // Simplified query:
            //   WHERE is_active = true AND deleted_at IS NULL
            //   AND category = ? AND price_per_slot BETWEEN ? AND ?
            //   ORDER BY created_at DESC
            // This is a composite index (one index on many columns).
            // Column order matters here:
            // - Columns checked with "=" come first (is_active, deleted_at, category).
            // - The range column (price_per_slot) comes last.
            // Why? Once Postgres narrows rows using the '=' columns, the next
            // column in the index is already in sorted order, so range check is fast.
            // Note: one composite index also follows the 'left to right' rule.
            // It helps queries that use the first columns, like WHERE is_active = true
            // or WHERE is_active = true AND deleted_at IS NULL. It cannot directly
            // help a query that only filters category, because category is not first.
            $table->index(
                ['is_active', 'deleted_at', 'category', 'price_per_slot'],
                'services_public_filters_idx'
            );

            // This index is for the vendor's own service list:
            //   WHERE fk_vendor_profile_id = ? ORDER BY created_at DESC
            // fk_vendor_profile_id finds only this vendor's rows, and created_at
            // helps sort latest first. It also helps join vendor_profiles -> services.
            $table->index(
                ['fk_vendor_profile_id', 'created_at'],
                'services_vendor_created_idx'
            );
        });

        // Public list checks that the service's vendor profile is approved:
        // approval_status = 'approved' AND deleted_at IS NULL
        // Both columns use '=', so order is not very important here.
        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->index(
                ['approval_status', 'deleted_at'],
                'vendor_profiles_approval_deleted_idx'
            );
        });

        Schema::table('slots', function (Blueprint $table) {
            // Used by slot list, overlap check, and date availability:
            // WHERE fk_service_id = ?
            // AND deleted_at IS NULL
            // AND start_time < ? AND end_time > ?
            // ORDER BY start_time
            // fk_service_id narrows to one service first. Then start_time and
            // end_time handle the time range. start_time also helps ORDER BY start_time.
            $table->index(
                ['fk_service_id', 'start_time', 'end_time'],
                'slots_service_time_idx'
            );

            // Used when loading available slots of a service:
            // WHERE fk_service_id = ? AND status = 'available'
            // AND deleted_at IS NULL ORDER BY start_time
            // fk_service_id and status both use '=', so they come before
            // start_time. Then Postgres can read rows in start_time order.
            $table->index(
                ['fk_service_id', 'status', 'start_time'],
                'slots_service_status_time_idx'
            );
        });

        // Production note for very big live tables:
        // Creating an index can block writes on the table for some time. Very
        // large production apps use CREATE INDEX CONCURRENTLY to avoid that.
        // For our current table size, normal $table->index() is fine.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes in reverse order. We pass the exact index name because
        // Laravel can otherwise guess a different auto-generated name.
        Schema::table('slots', function (Blueprint $table) {
            $table->dropIndex('slots_service_status_time_idx');
            $table->dropIndex('slots_service_time_idx');
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropIndex('vendor_profiles_approval_deleted_idx');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropIndex('services_vendor_created_idx');
            $table->dropIndex('services_public_filters_idx');
        });
    }
};
