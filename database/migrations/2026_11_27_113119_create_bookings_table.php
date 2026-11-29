<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {

            $table->id();

            // Booking identity
            $table->string('booking_reference', 50)->unique();

            // Relationships
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('car_id')
                ->constrained('cars')
                ->restrictOnDelete();

            $table->foreignId('company_agreement_id')
                ->constrained('company_agreements')
                ->restrictOnDelete();

            // Driver information snapshot
            $table->string('driver_name', 150);
            $table->string('driver_email', 255);
            $table->string('driver_phone', 25);
            $table->text('driver_license_number');

            // Pickup information snapshot
            $table->string('pickup_city', 100);
            $table->string('pickup_location', 255);

            // Rental period
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedInteger('rental_days');

            // Preparation time between bookings
            $table->unsignedSmallInteger('turnover_minutes')
                ->default(120);

            // Pricing snapshot
            $table->decimal('daily_price', 12, 3);
            $table->decimal('rental_amount', 12, 3);
            $table->decimal('insurance_amount', 12, 3)->default(0);
            $table->decimal('insurance_excess', 12, 3);
            $table->decimal('fees_amount', 12, 3)->default(0);
            $table->decimal('deposit_amount', 12, 3);
            $table->decimal('total_price', 12, 3);

            // Platform commission
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('commission_amount', 12, 3);

            // Currency
            $table->char('currency', 3)->default('JOD');

            // Booking lifecycle
            $table->enum('status', [
                'pending',
                'awaiting_payment',
                'confirmed',
                'active',
                'completed',
                'rejected',
                'cancelled',
                'expired',
                'no_show'
            ])->default('pending');

            // Booking approval
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            // Booking rejection
            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Request or payment expiration
            $table->timestamp('expires_at')->nullable();

            // Booking cancellation
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->decimal('cancellation_fee', 12, 3)->default(0);

            // Actual pickup and return
            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('returned_at')->nullable();

            // Terms and conditions snapshot
            $table->string('terms_version', 50);
           $table->dateTime('terms_accepted_at');
            $table->json('rental_terms_snapshot');

            $table->timestamps();

            // Availability lookup
            $table->index([
                'car_id',
                'status',
                'start_at',
                'end_at'
            ]);

            // Customer booking history
            $table->index(['user_id', 'status']);

            // Expiration processing
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};