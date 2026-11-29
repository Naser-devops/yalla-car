<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\BookingService;
use App\Services\StripePaymentGateway;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class StripeAdapterTest extends DatabaseTestCase
{
    use Fixtures;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    public function test_official_sdk_checkout_and_refund_request_contracts_without_network(): void
    {
        config(['payments.stripe_secret' => 'sk_test_fixture_not_a_real_credential']);
        $transport = new class implements ClientInterface
        {
            public array $requests = [];

            public function request($method, $url, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                $this->requests[] = compact('method', 'url', 'headers', 'params');
                $reply = match (parse_url($url, PHP_URL_PATH)) {
                    '/v1/account' => ['id' => 'acct_fixture', 'object' => 'account', 'country' => 'US'],
                    '/v1/country_specs/US' => ['id' => 'US', 'object' => 'country_spec', 'supported_payment_currencies' => ['usd']],
                    '/v1/checkout/sessions' => ['id' => 'cs_test_fixture', 'object' => 'checkout.session', 'livemode' => false, 'url' => 'https://checkout.stripe.com/fixture'],
                    '/v1/refunds' => ['id' => 're_fixture', 'object' => 'refund', 'status' => 'succeeded', 'amount' => $params['amount'], 'currency' => 'usd', 'payment_intent' => $params['payment_intent']],
                    default => throw new \RuntimeException('Unexpected SDK endpoint: '.$url)
                };

                return [json_encode($reply), 200, []];
            }
        };
        ApiRequestor::setHttpClient($transport);
        $car = $this->eligibleCar();
        $booking = app(BookingService::class)->create(User::factory()->create(), $this->bookingData($car));
        $payment = new Payment;
        $payment->forceFill(['booking_id' => $booking->id, 'payment_reference' => 'adapter-fixture', 'provider' => 'stripe', 'idempotency_key' => 'adapter-checkout-key', 'amount' => '78.500', 'currency' => 'JOD', 'charge_currency' => 'USD', 'charge_amount_minor' => 10990, 'checkout_expires_at' => now()->addMinutes(31), 'status' => 'pending']);
        $payment->save();
        $gateway = new StripePaymentGateway;
        $session = $gateway->checkout($payment);
        $this->assertSame('cs_test_fixture', $session['id']);
        $request = $transport->requests[2];
        $this->assertSame(10990, $request['params']['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('usd', $request['params']['line_items'][0]['price_data']['currency']);
        $this->assertSame(['card'], $request['params']['allowed_payment_method_types']);
        $this->assertArrayNotHasKey('payment_method_types', $request['params']);
        $this->assertSame((string) $booking->id, $request['params']['metadata']['booking_id']);
        $this->assertStringContainsString('adapter-checkout-key', implode(' ', $request['headers']));
        $payment->stripe_payment_intent_id = 'pi_fixture';
        $payment->save();
        $refund = new Refund;
        $refund->forceFill(['payment_id' => $payment->id, 'refund_reference' => 'adapter-refund', 'idempotency_key' => 'adapter-refund-key', 'amount' => '1.000', 'charge_amount_minor' => 140, 'reason' => 'Synthetic fixture', 'status' => 'pending']);
        $refund->save();
        $result = $gateway->refund($refund);
        $this->assertSame('refund', $result['object']);
        $this->assertArrayNotHasKey('livemode', $result);
        $this->assertSame(140, $transport->requests[3]['params']['amount']);
        $this->assertStringContainsString('adapter-refund-key', implode(' ', $transport->requests[3]['headers']));
    }

    public function test_missing_or_live_configuration_is_rejected_before_network(): void
    {
        config(['payments.stripe_secret' => 'sk_live_fixture_not_a_real_credential']);
        try {
            (new StripePaymentGateway)->checkout(new Payment);
            $this->fail('Live prefix must be rejected.');
        } catch (HttpException $error) {
            $this->assertSame(503,$error->getStatusCode());
        }
    }
}
