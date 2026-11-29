<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('offered_commission_rate', 5, 2)->default(10);
            $table->string('offered_agreement_version', 50)->default('academic-2026-1');
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['offered_commission_rate', 'offered_agreement_version']));
    }
};
