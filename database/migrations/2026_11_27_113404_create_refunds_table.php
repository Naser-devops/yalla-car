<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {

            $table->id();

            // Payment relationship
            $table->foreignId('payment_id')
                ->constrained('payments')
                ->restrictOnDelete();

            // User who requested the refund
            $table->foreignId('requested_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Refund identity
            $table->string('refund_reference', 100)->unique();

            $table->string('provider_refund_id', 255)
                ->nullable()
                ->unique();

            // Duplicate refund prevention
            $table->string('idempotency_key', 100)->unique();

            // Refund information
            $table->decimal('amount', 12, 3);
            $table->text('reason');

            // Refund lifecycle
            $table->enum('status', [
                'pending',
                'processing',
                'completed',
                'failed'
            ])->default('pending');

            // Refund timestamps
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            // Performance index
            $table->index(['payment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};