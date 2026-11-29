<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\Refund;
use Stripe\StripeClient;

class StripePaymentGateway implements PaymentGatewayInterface
{
    private function client(): StripeClient
    {
        $key = (string) config('payments.stripe_secret');
        abort_unless(str_starts_with($key, 'sk_test_') || str_starts_with($key, 'rk_test_'), 503, 'Stripe TEST credentials are not configured.');

        return new StripeClient(['api_key' => $key, 'max_network_retries' => 2]);
    }

    public function checkout(Payment $payment): array
    {
        $client = $this->client();
        abort_unless($payment->charge_currency === 'USD', 422, 'Use explicitly configured USD TEST presentment; JOD minor-unit support is not verified by Stripe.');
        $account = $client->accounts->retrieve();
        $spec = $client->countrySpecs->retrieve($account->country);
        abort_unless(in_array(strtolower($payment->charge_currency), $spec->supported_payment_currencies, true), 422, 'This Stripe account does not support the configured test currency. Configure and disclose a supported currency.');
        $metadata = ['payment_id' => (string) $payment->id, 'booking_id' => (string) $payment->booking_id, 'user_id' => (string) $payment->booking->user_id];
        $session = $client->checkout->sessions->create(['mode' => 'payment', 'allowed_payment_method_types' => ['card'], 'client_reference_id' => (string) $payment->booking_id, 'metadata' => $metadata, 'payment_intent_data' => ['metadata' => $metadata],
            'line_items' => [['price_data' => ['currency' => strtolower($payment->charge_currency), 'unit_amount' => $payment->charge_amount_minor, 'product_data' => ['name' => 'YALLA CAR TEST rental '.$payment->booking->booking_reference]], 'quantity' => 1]],
            'success_url' => url('/payments/success'), 'cancel_url' => url('/payments/cancel'), 'expires_at' => $payment->checkout_expires_at->timestamp], ['idempotency_key' => $payment->idempotency_key]);
        abort_if($session->livemode, 502, 'Live payments are disabled.');

        return ['id' => $session->id, 'url' => $session->url];
    }

    public function intent(string $id): array
    {
        return $this->client()->paymentIntents->retrieve($id)->toArray();
    }

    public function refund(Refund $refund): array
    {
        return $this->client()->refunds->create(['payment_intent' => $refund->payment->stripe_payment_intent_id, 'amount' => $refund->charge_amount_minor, 'metadata' => ['refund_id' => (string) $refund->id]], ['idempotency_key' => $refund->idempotency_key])->toArray();
    }

    public function expire(string $session): void
    {
        $client = $this->client();
        $record = $client->checkout->sessions->retrieve($session);
        if ($record->status === 'open') {
            $client->checkout->sessions->expire($session);
        }
    }
}
