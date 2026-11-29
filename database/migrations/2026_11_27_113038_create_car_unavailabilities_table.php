<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_unavailabilities', function (Blueprint $table) {

            $table->id();

            // Car relationship
            $table->foreignId('car_id')
                ->constrained('cars')
                ->restrictOnDelete();

            // User who created the block
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Unavailability period
            $table->dateTime('start_at');
            $table->dateTime('end_at');

            // Unavailability type
            $table->enum('type', [
                'maintenance',
                'manual_block',
                'external_booking'
            ]);

            $table->text('reason')->nullable();

            $table->timestamps();

            // Availability lookup index
            $table->index([
                'car_id',
                'start_at',
                'end_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_unavailabilities');
    }
};