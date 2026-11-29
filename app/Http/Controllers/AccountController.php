<?php

namespace App\Http\Controllers;

use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Services\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['name' => 'required|string|max:150', 'phone' => 'required|string|max:25', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)]]);
        $emailChanged = $data['email'] !== $user->email;
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->fill($data)->save();
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'Profile saved.']);
    }

    public function earnings(Request $request)
    {
        $query = Booking::where('status', 'completed')->whereHas('payments', fn ($q) => $q->whereNotNull('paid_at'))->with('payments.refunds');
        if ($request->user()->role->value === 'company') {
            $query->whereHas('car.company', fn ($q) => $q->where('owner_id', $request->user()->id));
        }
        $gross = 0;
        $refunds = 0;
        $commission = 0;
        foreach ($query->get() as $booking) {
            foreach ($booking->payments as $payment) {
                if (! $payment->paid_at) {
                    continue;
                }$amount = Money::minor($payment->amount);
                $refunded = $payment->refunds->where('status', RefundStatus::COMPLETED)->sum(fn ($r) => Money::minor($r->amount));
                $gross += $amount;
                $refunds += $refunded;
                $commission += intdiv(Money::minor($booking->commission_amount) * max(0, $amount - $refunded) + intdiv($amount, 2), $amount);
            }
        }

        return response()->json(['gross_jod' => Money::decimal($gross), 'refunded_jod' => Money::decimal($refunds), 'commission_jod' => Money::decimal($commission), 'company_net_jod' => Money::decimal(max(0, $gross - $refunds - $commission)), 'basis' => 'Completed rentals with verified payments; commission is adjusted proportionally for completed refunds.']);
    }
}
