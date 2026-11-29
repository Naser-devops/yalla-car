<?php

namespace App\Console\Commands;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ExpireBookings extends Command
{
    protected $signature = 'rentals:expire';

    protected $description = 'Expire stale rental requests and close associated Stripe Checkout sessions';

    public function handle(BookingService $bookings, PaymentGatewayInterface $gateway): int
    {
        Booking::whereIn('status', ['pending', 'awaiting_payment'])->where('expires_at', '<=', now())->chunkById(100, function ($rows) use ($bookings) {
            foreach ($rows as $booking) {
                try {
                    $bookings->transition($booking, 'expired');
                } catch (ValidationException $e) {
                }
            }
        });
        Booking::whereIn('status', ['expired', 'cancelled'])->whereHas('payments', fn ($q) => $q->where('status', 'pending')->whereNotNull('stripe_checkout_session_id'))->with('payments')->chunkById(100, function ($rows) use ($gateway) {
            foreach ($rows as $booking) {
                foreach ($booking->payments as $payment) {
                    if ($payment->status->value === 'pending' && $payment->stripe_checkout_session_id) {
                        try {
                            $gateway->expire($payment->stripe_checkout_session_id);
                        } catch (\Throwable $e) {
                            $this->warn('Could not expire checkout for payment '.$payment->id.'; retry on next run.');
                        }
                    }
                }
            }
        });

        return self::SUCCESS;
    }
}
