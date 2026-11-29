<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_inspections', function (Blueprint $table) {

            $table->id();

            // Booking relationship
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            // Inspection creator
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Inspection type
            $table->enum('type', [
                'pickup',
                'return'
            ]);

            // Vehicle condition
            $table->unsignedInteger('odometer_km');
            $table->unsignedTinyInteger('fuel_level');
            $table->text('condition_notes')->nullable();
            $table->text('damage_description')->nullable();

            // Inspection status
            $table->enum('status', [
                'draft',
                'submitted',
                'confirmed',
                'disputed'
            ])->default('draft');

            // Inspection date
            $table->dateTime('inspected_at');

            // Confirmation timestamps
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('company_confirmed_at')->nullable();

            // Admin dispute review
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();

            $table->timestamps();

            // One inspection per type for each booking
            $table->unique(['booking_id', 'type']);

            // Performance index
            $table->index(['status', 'inspected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_inspections');
    }
};