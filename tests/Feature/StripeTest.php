<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Stripe\WebhookSignature;
use Tests\DatabaseTestCase;
use Tests\FakePaymentGateway;
use Tests\Fixtures;

class StripeTest extends DatabaseTestCase
{
    use Fixtures;

    private FakePaymentGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->gateway = new FakePaymentGateway;
        $this->app->instance(PaymentGatewayInterface::class, $this->gateway);
        config(['payments.webhook_secret' => 'whsec_synthetic_test_only', 'payments.currency' => 'JOD']);
    }

    private function approved(): Booking
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $booking = app(BookingService::class)->create($user, $this->bookingData($car));
        $booking = app(BookingService::class)->transition($booking, 'awaiting_payment', $car->company->owner);
        $this->actingAs($user);

        return $booking;
    }

    private function checkout(Booking $booking): Payment
    {
        $quote = app(PaymentService::class)->quote($booking);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/checkout', $quote)->assertOk();

        return $booking->payments()->firstOrFail();
    }

    private function event(Payment $payment, string $id = 'evt_test'): array
    {
        $metadata = ['payment_id' => (string) $payment->id, 'booking_id' => (string) $payment->booking_id, 'user_id' => (string) $payment->booking->user_id];
        $intent = 'pi_test_'.$payment->id;
        $this->gateway->intents[$intent] = ['id' => $intent, 'status' => 'succeeded', 'livemode' => false, 'amount_received' => $payment->charge_amount_minor, 'currency' => strtolower($payment->charge_currency), 'metadata' => $metadata];

        return ['id' => $id, 'object' => 'event', 'livemode' => false, 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => $payment->stripe_checkout_session_id, 'object' => 'checkout.session', 'mode' => 'payment', 'client_reference_id' => (string) $payment->booking_id, 'payment_status' => 'paid', 'payment_intent' => $intent, 'amount_total' => $payment->charge_amount_minor, 'currency' => strtolower($payment->charge_currency), 'metadata' => $metadata]]];
    }

    private function deliver(array $event, ?string $signature = null)
    {
        $raw = json_encode($event);
        $signature ??= WebhookSignature::generateSignatureHeader($raw, config('payments.webhook_secret'));

        return $this->call('POST', '/api/v1/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature], $raw);
    }

    public function test_verified_payment_idempotency_duplicate_events_and_out_of_order_failure(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $this->checkout($booking);
        $this->assertSame(1, $this->gateway->checkouts);
        $event = $this->event($payment);
        $this->deliver($event)->assertOk();
        $this->deliver($event)->assertOk();
        $this->assertSame('confirmed', $booking->fresh()->status->value);
        $this->assertSame(1, DB::table('stripe_webhook_events')->count());
        $event['id'] = 'evt_expired';
        $event['type'] = 'checkout.session.expired';
        $event['data']['object']['payment_status'] = 'unpaid';
        $this->deliver($event)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status->value);
    }

    public function test_signature_amount_currency_and_owner_manipulation_are_rejected(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $event = $this->event($payment);
        $this->deliver($event, 'invalid')->assertStatus(400);
        $event['data']['object']['amount_total'] = 1;
        $this->deliver($event)->assertStatus(400);
        $event = $this->event($payment);
        $event['data']['object']['currency'] = 'usd';
        $this->deliver($event)->assertStatus(400);
        $this->assertSame('awaiting_payment', $booking->fresh()->status->value);
        $this->actingAs(User::factory()->create())->postJson('/api/v1/bookings/'.$booking->id.'/checkout', ['currency' => 'JOD', 'amount_minor' => 78500])->assertForbidden();
    }

    public function test_late_payment_is_preserved_for_refund_without_confirmation(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $booking->expires_at = now()->subMinute();
        $booking->save();
        $this->deliver($this->event($payment))->assertOk();
        $this->assertSame('awaiting_payment', $booking->fresh()->status->value);
        $this->assertSame('refund_pending', $payment->fresh()->status->value);
    }

    public function test_full_partial_duplicate_and_excessive_refunds(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $this->deliver($this->event($payment))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['amount' => '20.000', 'reason' => 'Synthetic test', 'idempotency_key' => (string) Str::uuid()];
        $url = '/api/v1/payments/'.$payment->id.'/refunds';
        $this->postJson($url, $data)->assertOk();
        $this->postJson($url, $data)->assertOk();
        $this->assertSame(1, $this->gateway->refunds);
        $this->postJson($url, ['amount' => '60.000', 'reason' => 'Excess', 'idempotency_key' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson($url, ['amount' => '58.500', 'reason' => 'Remaining', 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->assertSame('refunded', $payment->fresh()->status->value);
        $this->actingAs(User::findOrFail($booking->user_id))->getJson('/api/v1/bookings')
            ->assertJsonPath('data.0.payments.0.charge_currency', 'JOD')
            ->assertJsonPath('data.0.payments.0.charge_amount_minor', 78500)
            ->assertJsonPath('data.0.payments.0.refunds.0.charge_amount_minor', 20000);
    }

    public function test_expired_checkout_is_recorded_as_failed(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $event = $this->event($payment);
        $event['type'] = 'checkout.session.expired';
        $event['data']['object']['payment_status'] = 'unpaid';
        $this->deliver($event)->assertOk();
        $this->assertSame('failed', $payment->fresh()->status->value);
    }

    public function test_cancel_redirect_does_not_confirm_and_failed_payment_is_preserved(): void
    {
        $booking = $this->approved();
        $payment = $this->checkout($booking);
        $this->get('/payments/cancel')->assertOk();
        $this->get('/payments/success')->assertOk();
        $this->assertSame('awaiting_payment', $booking->fresh()->status->value);
        $this->checkout($booking);
        $this->assertSame(1, $this->gateway->checkouts);
        $event = $this->event($payment);
        $event['type'] = 'checkout.session.async_payment_failed';
        $event['data']['object']['payment_status'] = 'unpaid';
        $this->deliver($event)->assertOk();
        $this->assertSame('failed', $payment->fresh()->status->value);
        $this->assertNull($booking->fresh()->confirmed_at);
    }

    public function test_failed_attempt_can_retry_with_new_idempotency_key(): void
    {
        $booking = $this->approved();
        $first = $this->checkout($booking);
        $event = $this->event($first, 'evt_first_expired');
        $event['type'] = 'checkout.session.expired';
        $event['data']['object']['payment_status'] = 'unpaid';
        $this->deliver($event)->assertOk();
        $quote = app(PaymentService::class)->quote($booking);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/checkout', $quote)->assertOk();
        $second = $booking->payments()->latest('id')->firstOrFail();
        $this->assertNotSame($first->idempotency_key, $second->idempotency_key);
        $this->assertSame(2, $this->gateway->checkouts);
        $this->deliver($this->event($second, 'evt_second_paid'))->assertOk();
        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_usd_conversion_is_explicit_and_persisted(): void
    {
        config(['payments.currency' => 'USD', 'payments.usd_rate_micros' => 1400000]);
        $booking = $this->approved();
        $quote = app(PaymentService::class)->quote($booking);
        $this->assertSame(10990, $quote['amount_minor']);
        $this->postJson('/api/v1/bookings/'.$booking->id.'/checkout', ['currency' => 'JOD', 'amount_minor' => 78500])->assertUnprocessable();
        $payment = $this->checkout($booking);
        $this->assertSame('USD', $payment->charge_currency);
        $this->assertSame(1400000, $payment->conversion_snapshot['rate_micros']);
    }
}
