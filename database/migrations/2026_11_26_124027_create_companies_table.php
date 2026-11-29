<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {

            $table->id();

            // Company ownership
            $table->foreignId('owner_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // Business information
            $table->string('name', 200);
            $table->string('registration_number', 100)->unique();
            $table->unsignedSmallInteger('founded_year');
            $table->unsignedInteger('declared_fleet_size');

            // Contact information
            $table->string('email', 255);
            $table->string('phone', 25);
            $table->string('city', 100);
            $table->string('address', 255);
            $table->text('description')->nullable();

            // Company status
            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'suspended',
                'archived'
            ])->default('pending');

            // Admin approval
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('suspended_at')->nullable();

            // Record management
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
