<?php

namespace Tests;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\Refund;

class FakePaymentGateway implements PaymentGatewayInterface
{
    public array $intents = [];

    public int $checkouts = 0;

    public int $refunds = 0;

    public function checkout(Payment $payment): array
    {
        $this->checkouts++;

        return ['id' => 'cs_test_'.$payment->id, 'url' => 'https://checkout.stripe.com/test-fixture'];
    }

    public function intent(string $id): array
    {
        return $this->intents[$id];
    }

    public function refund(Refund $refund): array
    {
        $this->refunds++;

        return ['id' => 're_test_'.$refund->id, 'object' => 'refund', 'status' => 'succeeded', 'amount' => $refund->charge_amount_minor, 'currency' => strtolower($refund->payment->charge_currency), 'payment_intent' => $refund->payment->stripe_payment_intent_id];
    }

    public function expire(string $session): void {}
}
