<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->timestamp('checkout_expires_at')->nullable();
            $table->char('charge_currency', 3)->nullable();
            $table->unsignedBigInteger('charge_amount_minor')->nullable();
            $table->json('conversion_snapshot')->nullable();
        });
        Schema::table('refunds', fn (Blueprint $table) => $table->unsignedBigInteger('charge_amount_minor')->nullable());
        Schema::create('stripe_webhook_events', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_webhook_events');
        Schema::table('refunds', fn (Blueprint $table) => $table->dropColumn('charge_amount_minor'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['stripe_checkout_session_id', 'stripe_payment_intent_id', 'checkout_url', 'checkout_expires_at', 'charge_currency', 'charge_amount_minor', 'conversion_snapshot']));
    }
};
