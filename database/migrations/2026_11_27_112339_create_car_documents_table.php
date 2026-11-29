<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_documents', function (Blueprint $table) {

            $table->id();

            // Car relationship
            $table->foreignId('car_id')
                ->constrained('cars')
                ->restrictOnDelete();

            // Document information
            $table->enum('type', [
                'vehicle_registration',
                'insurance_policy'
            ]);

            $table->text('document_number')->nullable();

            // File information
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            // Document validity
            $table->date('issued_at')->nullable();
            $table->date('expires_at');

            // Verification status
            $table->enum('status', [
                'pending',
                'verified',
                'rejected'
            ])->default('pending');

            // Admin review
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Document replacement
            $table->timestamp('superseded_at')->nullable();

            $table->timestamps();

            // Performance indexes
            $table->index(['car_id', 'type']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_documents');
    }
};