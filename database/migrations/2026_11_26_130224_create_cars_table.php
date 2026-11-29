<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {

            $table->id();

            // Company relationship
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            // Vehicle information
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->unsignedSmallInteger('year');
            $table->string('registration_number', 50)->unique();

            // Vehicle specifications
            $table->enum('category', [
                'economy',
                'family',
                'suv',
                'luxury'
            ]);

            $table->enum('transmission', [
                'automatic',
                'manual'
            ]);

            $table->enum('fuel_type', [
                'petrol',
                'diesel',
                'hybrid',
                'electric'
            ]);

            $table->unsignedTinyInteger('seats');

            // Pricing
            $table->decimal('daily_price', 12, 3);
            $table->decimal('deposit_amount', 12, 3);

            // Insurance
            $table->text('insurance_description');
            $table->decimal('insurance_excess', 12, 3);

            // Additional charges
            $table->decimal('mandatory_fee', 12, 3);

            // Rental policies
            $table->unsignedInteger('mileage_limit')->nullable();
            $table->string('fuel_policy', 100);
            $table->text('cancellation_policy')->nullable();

            // Pickup location
            $table->string('pickup_city', 100);
            $table->string('pickup_location', 255);

            // Vehicle description
            $table->text('description')->nullable();

            // Operational status
            $table->enum('status', [
                'active',
                'inactive',
                'maintenance'
            ])->default('inactive');

            // Admin verification
            $table->enum('verification_status', [
                'pending',
                'verified',
                'rejected'
            ])->default('pending');

            $table->timestamps();
            $table->softDeletes();

            // Performance indexes
            $table->index(['company_id', 'status']);
            $table->index([
                'pickup_city',
                'category',
                'status',
                'verification_status'
            ]);
            $table->index('daily_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
