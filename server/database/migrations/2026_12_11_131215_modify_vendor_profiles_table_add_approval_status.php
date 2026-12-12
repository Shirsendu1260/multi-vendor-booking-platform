<?php

use App\VendorProfileApprovalStatusEnum;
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
        Schema::table('vendor_profiles', function (Blueprint $table) {
            // Remove old is_approved column
            $table->dropColumn('is_approved');

            // Rename these old columns
            $table->renameColumn('approved_by', 'reviewed_by');
            $table->renameColumn('approved_at', 'reviewed_at');

            // Add these columns
            $table->string('approval_status', 30)
                ->default(VendorProfileApprovalStatusEnum::PENDING->value)
                ->comment('pending, approved, rejected')
                ->after('business_name');
            $table->string('review_reason', 500)->nullable()->after('approval_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropColumn('approval_status');
            $table->dropColumn('review_reason');
            $table->renameColumn('reviewed_by', 'approved_by');
            $table->renameColumn('reviewed_at', 'approved_at');
            $table->boolean('is_approved')->default(false)->after('business_name');
        });
    }
};
