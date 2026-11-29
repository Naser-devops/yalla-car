<?php

namespace App\Jobs;

use App\Models\Refund;
use App\Services\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessRefund implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $refundId) {}

    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(PaymentService $payments): void
    {
        $refund = Refund::findOrFail($this->refundId);
        if ($refund->created_at->lt(now()->subHours(23)) && ! $refund->provider_refund_id) {
            throw new \RuntimeException('Refund requires provider reconciliation before its idempotency window expires.');
        }
        $payments->sendRefund($refund);
    }
}
