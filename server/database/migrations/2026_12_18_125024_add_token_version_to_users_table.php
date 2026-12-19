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
        // Every JWT stores the user's token_version at the time it is created.
        // Password change/reset increases this number, so old tokens no longer match.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('token_version')
                ->default(0)
                ->after('password')
                ->comment('Used to revoke old JWTs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('token_version');
        });
    }
};
