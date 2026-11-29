<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            $table->id();

            // Booking relationship
            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            // Payment identity
            $table->string('payment_reference', 100)->unique();

            // Payment provider
            $table->string('provider', 50);
            $table->string('provider_transaction_id', 255)
                ->nullable();

            // Duplicate payment prevention
            $table->string('idempotency_key', 100)->unique();

            // Payment method
            $table->string('payment_method', 30)->nullable();

            // Financial information
            $table->decimal('amount', 12, 3);
            $table->char('currency', 3)->default('JOD');

            // Payment lifecycle
            $table->enum('status', [
                'pending',
                'paid',
                'failed',
                'refund_pending',
                'partially_refunded',
                'refunded'
            ])->default('pending');

            // Payment timestamps
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();

            // Failure information
            $table->string('failure_code', 100)->nullable();

            $table->timestamps();

            // Prevent duplicate provider transactions
            $table->unique([
                'provider',
                'provider_transaction_id'
            ]);

            // Performance indexes
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};