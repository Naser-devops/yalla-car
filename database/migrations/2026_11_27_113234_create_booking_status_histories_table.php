<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_status_histories', function (Blueprint $table) {

            $table->id();

            // Booking relationship
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            // User responsible for the change
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Status transition
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);

            // Change reason
            $table->text('reason')->nullable();

            // Audit timestamp
            $table->timestamp('created_at')->useCurrent();

            // Performance index
            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');
    }
};