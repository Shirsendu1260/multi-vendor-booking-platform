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
        Schema::create('otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_user_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->comment("FK with 'users'");
            $table->string('otp_hash'); //  hash('sha256', $otp) fast hash
            $table->string('purpose', 100);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->boolean('is_consumed')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('otps');
    }
};
