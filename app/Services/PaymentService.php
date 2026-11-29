<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Jobs\ProcessRefund;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private PaymentGatewayInterface $gateway) {}

    public function quote(Booking $booking): array
    {
        $fils = Money::minor($booking->total_price);
        $currency = config('payments.currency');
        abort_unless($fils > 0 && $fils <= 99999999, 422, 'Amount exceeds the academic checkout limit.');
        if ($currency === 'JOD') {
            return ['currency' => 'JOD', 'amount_minor' => $fils, 'rate_micros' => 1000000, 'precision' => 3];
        }
        abort_unless($currency === 'USD' && config('payments.usd_rate_micros') > 0 && config('payments.usd_rate_micros') <= 10000000, 503, 'Configure JOD or an explicitly disclosed USD test conversion.');

        $minor = intdiv($fils * config('payments.usd_rate_micros') + 5000000, 10000000);
        abort_unless($minor > 0 && $minor <= 99999999, 422, 'Converted test charge exceeds supported amount limits.');
        return ['currency' => 'USD', 'amount_minor' => $minor, 'rate_micros' => config('payments.usd_rate_micros'), 'precision' => 2];
    }

    public function checkout(Booking $booking, array $accepted): Payment
    {
        // Persist the attempt before external requests; preserve its key on transport failure.
        $payment = DB::transaction(function () use ($booking, $accepted) {
            Car::withTrashed()->lockForUpdate()->findOrFail($booking->car_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless($booking->status->value === 'awaiting_payment' && $booking->expires_at->isFuture(), 422, 'Payment requires a current approved booking.');
            app(AvailabilityService::class)->assert($booking->car, $booking->start_at, $booking->end_at, $booking->id);
            $existing = $booking->payments()->latest('id')->first();
            $quote = $existing && $existing->status->value === 'pending' ? $existing->conversion_snapshot : $this->quote($booking);
            abort_unless(($accepted['currency'] ?? null) === $quote['currency'] && (int) ($accepted['amount_minor'] ?? 0) === $quote['amount_minor'], 422, 'Review and accept the displayed payment currency and amount.');
            if ($existing && $existing->status->value === 'pending') {
                abort_if($existing->checkout_expires_at?->isPast(), 422, 'Checkout expired; wait for provider reconciliation before retrying.');
                return $existing;
            }
            abort_if($booking->payments()->whereNotNull('paid_at')->exists() || ($existing && $existing->status->value !== 'failed'), 422, 'A verified or unresolved payment already exists.');
            $payment = new Payment;
            $payment->forceFill(['booking_id' => $booking->id, 'payment_reference' => 'PAY-'.Str::ulid(), 'provider' => 'stripe', 'idempotency_key' => 'checkout-booking-'.$booking->id.'-'.Str::ulid(), 'amount' => $booking->total_price, 'currency' => 'JOD', 'status' => 'pending', 'charge_currency' => $quote['currency'], 'charge_amount_minor' => $quote['amount_minor'], 'conversion_snapshot' => $quote, 'checkout_expires_at' => now()->addHour()]);
            $payment->save();

            return $payment;
        });
        if ($payment->stripe_checkout_session_id) {
            return $payment;
        }

        return DB::transaction(function () use ($payment) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if (! $payment->stripe_checkout_session_id) {
                $session = $this->gateway->checkout($payment);
                $payment->stripe_checkout_session_id = $session['id'];
                $payment->checkout_url = $session['url'];
                $payment->save();
            }

            return $payment;
        });
    }

    public function webhook(array $event): void
    {
        abort_if(($event['livemode'] ?? true) !== false, 400, 'Only test events are accepted.');
        if (DB::table('stripe_webhook_events')->where('id', $event['id'])->exists()) return;
        $type = $event['type'];
        $object = $event['data']['object'];
        if (str_starts_with($type, 'refund.')) {
            $this->refundEvent($event);

            return;
        }
        if (! in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed', 'checkout.session.expired'])) {
            return;
        }
        $payment = Payment::where('stripe_checkout_session_id', $object['id'])->first();
        if (! $payment) {
            abort_if(isset($object['metadata']['payment_id']), 503, 'Checkout record not yet available; retry event.');
            return;
        }
        $paid = in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded']) && ($object['payment_status'] ?? null) === 'paid';
        $intent = $paid ? $this->gateway->intent($object['payment_intent'] ?? '') : null;
        DB::transaction(function () use ($event, $object, $payment, $paid, $intent, $type) {
            $booking = $payment->booking;
            Car::withTrashed()->lockForUpdate()->findOrFail($booking->car_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if (DB::table('stripe_webhook_events')->where('id', $event['id'])->exists()) {
                return;
            }
            if ($paid) {
                abort_unless(($object['mode'] ?? null) === 'payment' && (string) ($object['client_reference_id'] ?? '') === (string) $booking->id, 400, 'Wrong booking.');
                foreach (['payment_id' => $payment->id, 'booking_id' => $booking->id, 'user_id' => $booking->user_id] as $key => $expected) {
                    abort_unless((string) ($object['metadata'][$key] ?? '') === (string) $expected && (string) ($intent['metadata'][$key] ?? '') === (string) $expected, 400, 'Payment identity mismatch.');
                }
                abort_unless(($intent['livemode'] ?? true) === false && ($intent['status'] ?? null) === 'succeeded' && ($intent['id'] ?? null) === ($object['payment_intent'] ?? null), 400, 'Payment intent not verified.');
                abort_unless((int) ($object['amount_total'] ?? -1) === $payment->charge_amount_minor && (int) ($intent['amount_received'] ?? -1) === $payment->charge_amount_minor && strtoupper($object['currency'] ?? '') === $payment->charge_currency && strtoupper($intent['currency'] ?? '') === $payment->charge_currency, 400, 'Amount or currency mismatch.');
                if (! $payment->paid_at) {
                    $payment->stripe_payment_intent_id = $intent['id'];
                    $payment->provider_transaction_id = $intent['id'];
                    $payment->status = 'paid';
                    $paidAt = isset($event['created']) && is_numeric($event['created']) ? \Carbon\Carbon::createFromTimestampUTC((int) $event['created']) : now();
                    $payment->paid_at = $paidAt;
                    $payment->save();
                    if (! app(BookingService::class)->confirmPaidLocked($booking, $paidAt)) {
                        $payment->status = 'refund_pending';
                        $payment->failure_code = 'late_or_ineligible_payment';
                        $payment->save();
                        $refund = $this->reserveRefund($payment, $payment->amount, 'Late or ineligible payment', $booking->user_id, 'late-refund-'.$payment->id);
                        ProcessRefund::dispatch($refund->id)->afterCommit();
                    }app(ActivityLogService::class)->record('payment.verified', $payment);
                }
            } elseif (! $payment->paid_at && in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'])) {
                $payment->status = 'failed';
                $payment->failed_at = now();
                $payment->failure_code = $type;
                $payment->save();
            }
            DB::table('stripe_webhook_events')->insert(['id' => $event['id'], 'type' => $type, 'processed_at' => now()]);
        }, 3);
    }

    public function reserveRefund(Payment $payment, string $amount, string $reason, int $actor, string $key): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $actor, $key) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $existing = Refund::where('idempotency_key', $key)->first();
            if ($existing) {
                abort_unless($existing->payment_id === $payment->id && $existing->amount === Money::decimal(Money::minor($amount)), 422, 'Idempotency key was used for another refund.');

                return $existing;
            }
            abort_unless($payment->paid_at && $payment->stripe_payment_intent_id, 422, 'Only verified payments can be refunded.');
            $reserved = $payment->refunds()->whereIn('status', ['pending', 'processing', 'completed'])->get();
            $used = $reserved->sum(fn ($r) => Money::minor($r->amount));
            $total = Money::minor($payment->amount);
            $minor = Money::minor($amount);
            $eligible = $payment->failure_code === 'late_or_ineligible_payment' ? $total : $total - Money::minor($payment->booking->cancellation_fee);
            abort_unless($minor > 0 && $minor + $used <= $eligible, 422, 'Refund exceeds eligible remaining amount.');
            $usedCharge = (int) $reserved->sum('charge_amount_minor');
            $charge = intdiv(($used + $minor) * $payment->charge_amount_minor + intdiv($total, 2), $total) - $usedCharge;
            abort_unless($charge > 0, 422, 'Refund is below the charge currency precision.');
            $refund = new Refund;
            $refund->forceFill(['payment_id' => $payment->id, 'requested_by' => $actor, 'refund_reference' => 'REF-'.Str::ulid(), 'idempotency_key' => $key, 'amount' => Money::decimal($minor), 'charge_amount_minor' => $charge, 'reason' => $reason, 'status' => 'pending', 'initiated_at' => now()]);
            $refund->save();

            return $refund;
        });
    }

    public function queueEligibleRefund(Booking $booking, string $reason, int $actor): void
    {
        foreach ($booking->payments()->whereNotNull('paid_at')->lockForUpdate()->get() as $payment) {
            $used = $payment->refunds()->whereIn('status', ['pending', 'processing', 'completed'])->get()->sum(fn ($refund) => Money::minor($refund->amount));
            $remaining = Money::minor($payment->amount) - Money::minor($booking->cancellation_fee) - $used;
            if ($remaining <= 0) {
                continue;
            }
            $refund = $this->reserveRefund($payment, Money::decimal($remaining), $reason, $actor, 'automatic-refund-'.$payment->id);
            ProcessRefund::dispatch($refund->id)->afterCommit();
        }
    }

    public function sendRefund(Refund $refund): Refund
    {
        return DB::transaction(function () use ($refund) {
            $payment = Payment::lockForUpdate()->findOrFail($refund->payment_id);
            $refund = Refund::lockForUpdate()->findOrFail($refund->id);
            if (in_array($refund->status->value, ['completed', 'processing'])) {
                return $refund;
            }abort_unless($refund->status->value === 'pending', 422, 'Failed refunds require review.');
            $result = $this->gateway->refund($refund);
            // Refund objects have no livemode field. Test mode is enforced by the SDK key
            // and the already verified source PaymentIntent; webhook envelopes carry livemode.
            abort_unless(($result['object'] ?? null) === 'refund' && (int) ($result['amount'] ?? 0) === $refund->charge_amount_minor && ($result['payment_intent'] ?? null) === $payment->stripe_payment_intent_id && strtoupper($result['currency'] ?? '') === $payment->charge_currency, 502, 'Refund response mismatch.');
            $refund->provider_refund_id = $result['id'];
            $refund->status = match ($result['status']) {
                'succeeded' => 'completed','failed','canceled' => 'failed',default => 'processing'
            };
            $refund->processed_at = $refund->status->value === 'completed' ? now() : null;
            $refund->save();
            $this->refreshRefundStatus($payment);

            return $refund;
        });
    }

    private function refundEvent(array $event): void
    {
        $object = $event['data']['object'];
        $refund = Refund::where('provider_refund_id', $object['id'])->first();
        if (! $refund) {
            abort_if(isset($object['metadata']['refund_id']), 503, 'Refund record not yet available; retry event.');
            return;
        }
        DB::transaction(function () use ($event, $object, $refund) {
            $payment = Payment::lockForUpdate()->findOrFail($refund->payment_id);
            $refund = Refund::lockForUpdate()->findOrFail($refund->id);
            if (DB::table('stripe_webhook_events')->where('id', $event['id'])->exists()) {
                return;
            }abort_unless((int) $object['amount'] === $refund->charge_amount_minor && $object['payment_intent'] === $payment->stripe_payment_intent_id && strtoupper($object['currency']) === $payment->charge_currency, 400);
            if ($refund->status->value !== 'completed') {
                $refund->status = match ($object['status']) {
                    'succeeded' => 'completed','failed','canceled' => 'failed',default => 'processing'
                };
                $refund->processed_at = $refund->status->value === 'completed' ? now() : null;
                $refund->save();
                $this->refreshRefundStatus($payment);
            }DB::table('stripe_webhook_events')->insert(['id' => $event['id'], 'type' => $event['type'], 'processed_at' => now()]);
        });
    }

    private function refreshRefundStatus(Payment $payment): void
    {
        $sum = $payment->refunds()->where('status', 'completed')->get()->sum(fn ($r) => Money::minor($r->amount));
        if ($sum > 0) {
            $payment->status = $sum === Money::minor($payment->amount) ? 'refunded' : 'partially_refunded';
            $payment->save();
        }
    }
}
