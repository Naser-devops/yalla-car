<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_agreements', function (Blueprint $table) {

            $table->id();

            // Company relationship
            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            // Agreement acceptance
            $table->foreignId('accepted_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Agreement information
            $table->string('agreement_version', 50);
            $table->decimal('commission_rate', 5, 2);

            // Document integrity
            $table->string('document_path', 500);
            $table->string('document_hash', 64);

            // Agreement lifecycle
            $table->timestamp('accepted_at');
            $table->timestamp('superseded_at')->nullable();

            $table->timestamps();

            // Prevent duplicate agreement versions
            $table->unique([
                'company_id',
                'agreement_version'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_agreements');
    }
};