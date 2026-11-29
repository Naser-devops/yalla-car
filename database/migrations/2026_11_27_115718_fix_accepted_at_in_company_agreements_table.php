<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_agreements', function (Blueprint $table) {
            $table->dateTime('accepted_at')->change();
        });
    }

    public function down(): void
    {
        Schema::table('company_agreements', function (Blueprint $table) {
            $table->timestamp('accepted_at')
                ->useCurrent()
                ->useCurrentOnUpdate()
                ->change();
        });
    }
};