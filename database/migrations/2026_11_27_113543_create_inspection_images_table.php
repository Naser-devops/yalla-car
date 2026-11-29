<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_images', function (Blueprint $table) {

            $table->id();

            // Inspection relationship
            $table->foreignId('inspection_id')
                ->constrained('booking_inspections')
                ->restrictOnDelete();

            // Image information
            $table->string('path', 500);
            $table->string('angle', 30);

            // File integrity
            $table->string('file_hash', 64);

            // Evidence timestamps
            $table->dateTime('captured_at')->nullable();
            $table->dateTime('uploaded_at');

            $table->timestamps();

            // Performance index
            $table->index(['inspection_id', 'angle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_images');
    }
};