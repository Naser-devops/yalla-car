<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {

            $table->id();

            // Booking relationship
            $table->foreignId('booking_id')
                ->unique()
                ->constrained('bookings')
                ->restrictOnDelete();

            // Review information
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();

            // Moderation status
            $table->enum('status', [
                'published',
                'hidden'
            ])->default('published');

            $table->timestamps();

            // Performance index
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};