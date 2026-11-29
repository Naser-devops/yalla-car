<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeController extends Controller
{
    public function quote(Request $request, Booking $booking, PaymentService $service)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $payment = $booking->payments()->where('status', 'pending')->latest('id')->first();

        return response()->json($payment ? ['currency' => $payment->charge_currency, 'amount_minor' => $payment->charge_amount_minor, 'precision' => $payment->charge_currency === 'JOD' ? 3 : 2] : $service->quote($booking));
    }

    public function checkout(Request $request, Booking $booking, PaymentService $service)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $data = $request->validate(['currency' => 'required|in:JOD,USD', 'amount_minor' => 'required|integer|min:1']);
        $payment = $service->checkout($booking, $data);

        return response()->json(['url' => $payment->checkout_url]);
    }

    public function webhook(Request $request, PaymentService $service)
    {
        abort_unless(config('payments.webhook_secret'), 503, 'Webhook secret is not configured.');
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), config('payments.webhook_secret'));
        } catch (\UnexpectedValueException|SignatureVerificationException $e) {
            abort(400, 'Invalid webhook signature.');
        }$service->webhook($event->toArray());

        return response()->json(['received' => true]);
    }

    public function refund(Request $request, Payment $payment, PaymentService $service)
    {
        abort_unless($request->user()->role->value === 'admin', 403);
        $data = $request->validate(['amount' => 'required|decimal:0,3|gt:0', 'reason' => 'required|string|max:2000', 'idempotency_key' => 'required|uuid']);
        $refund = $service->reserveRefund($payment, $data['amount'], $data['reason'], $request->user()->id, $data['idempotency_key']);

        return response()->json(['data' => $service->sendRefund($refund)]);
    }
}
