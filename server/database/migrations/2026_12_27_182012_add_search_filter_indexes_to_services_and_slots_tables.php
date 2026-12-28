<?php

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
        // In the database, an index helps when a query filters (WHERE), joins
        // (JOIN), or sorts (ORDER BY) on that column. Without an index, Postgres
        // has to check every row in the table.
        // Why not index every column?
        // Index makes reads faster, but makes writes (INSERT/UPDATE/DELETE)
        // slower because every write must update the index too. Index also uses
        // disk space. So we add only the indexes our common queries need.
        // MySQL automatically adds an index for FK columns, but
        // Postgres does not. That is why some fk_* columns are inside the indexes below.

        // Search on title and location uses LIKE '%text%'.
        // A normal B-tree index cannot help when % is at the start, because the
        // database does not know where the text starts. So it scans all rows.
        // pg_trgm breaks text into 3-letter pieces (trigrams).
        // Example: "kolkata" -> " ko", "kol", "olk", "lka", "kat", "ata", "ta "
        // Then LIKE '%kolkata%' only checks rows that have "kol", "olk", "lka", "kat", "ata".
        // Full example:
        // services table:
        // id 1 | title "Wedding Hall"     | location "kolkata"
        // id 2 | title "Photo Studio"     | location "siliguri"
        // id 3 | title "Catering Service" | location "kolkata wb"
        // Query: WHERE location LIKE '%kolkata%'
        // Without index: Postgres checks all 3 rows.
        // With GIN index: looks up pieces "kol", "olk", "lka", "kat", "ata" and finds rows 1 and 3.
        // Row 2 is skipped.
        // GIN index stores each piece and the matching rows. Like a book index.
        // It makes search reads faster but writes slower and uses more space.
        // We add it only on title and location for now.
        // CREATE EXTENSION needs DB permission. On Cloud DBs such as Amazon RDS, if it fails, enable pg_trgm from the dashboard first.
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        DB::statement('
            CREATE INDEX IF NOT EXISTS services_title_trgm_idx
            ON services USING GIN (title gin_trgm_ops)
        ');

        DB::statement('
            CREATE INDEX IF NOT EXISTS services_location_trgm_idx
            ON services USING GIN (location gin_trgm_ops)
        ');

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
        // Drop trigram indexes by name since they were created with raw SQL.
        DB::statement('DROP INDEX IF EXISTS services_location_trgm_idx');
        DB::statement('DROP INDEX IF EXISTS services_title_trgm_idx');

        // We do not drop pg_trgm extension here. It is database-wide and safe to keep.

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
