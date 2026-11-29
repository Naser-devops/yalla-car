<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Models\Refund;

interface PaymentGatewayInterface
{
    public function checkout(Payment $payment): array;

    public function intent(string $id): array;

    public function refund(Refund $refund): array;

    public function expire(string $session): void;
}
