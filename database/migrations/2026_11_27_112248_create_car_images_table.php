<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_images', function (Blueprint $table) {

            $table->id();

            // Car relationship
            $table->foreignId('car_id')
                ->constrained('cars')
                ->cascadeOnDelete();

            // Image information
            $table->string('path', 500);
            $table->string('image_type', 30);
            $table->unsignedSmallInteger('position');
            $table->string('alt_text', 255)->nullable();

            $table->timestamps();

            // Prevent duplicate image positions
            $table->unique(['car_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_images');
    }
};