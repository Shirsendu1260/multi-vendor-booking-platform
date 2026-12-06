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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->bigInteger('fk_model_id'); // ID of the owning record (user, service, etc.)
            $table->string('model_type', 255); // Which model owns it, e.g. 'App\Models\User'
            $table->string('type', 100); // cast to MediaTypeEnum in the model

            // Unique identifier for the original file in Cloudinary, if stored there
            $table->string('cloudinary_original_file_public_id')->nullable();

            // Unique identifier for the thumbnail file in Cloudinary, if stored there
            $table->string('cloudinary_thumbnail_file_public_id')->nullable();
            
            $table->string('original_path')->nullable(); // Filled only when media uploaded to local storage
            $table->string('thumbnail_path')->nullable(); // Filled only when media uploaded to local storage
            $table->string('storage')->default('local'); // cast to MediaStorageTypeEnum in the model
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
