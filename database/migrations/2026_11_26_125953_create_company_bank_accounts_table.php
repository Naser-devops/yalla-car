<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_bank_accounts', function (Blueprint $table) {

            $table->id();

            // Company relationship
            $table->foreignId('company_id')
                ->unique()
                ->constrained('companies')
                ->restrictOnDelete();

            // Bank information
            $table->string('bank_name', 150);
            $table->text('account_holder_name');
            $table->text('iban');
            $table->string('iban_last_four', 4);

            // Verification status
            $table->enum('status', [
                'pending',
                'verified',
                'rejected'
            ])->default('pending');

            // Admin verification
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_bank_accounts');
    }
};
