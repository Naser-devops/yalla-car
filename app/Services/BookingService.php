<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Car;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function create(User $user, array $data): Booking
    {
        return DB::transaction(function () use ($user, $data) {
            $car = Car::lockForUpdate()->findOrFail($data['car_id']);
            $start = Carbon::parse($data['start_at'])->utc();
            $end = Carbon::parse($data['end_at'])->utc();
            if ($start->lte(now()->addMinutes(config('rental.response_minutes') + config('rental.payment_minutes'))) || $end->lessThanOrEqualTo($start) || $start->diffInDays($end) > 365) {
                throw ValidationException::withMessages(['start_at' => 'Choose pickup after the approval and payment window, with a rental period of at most 365 days.']);
            }
            app(AvailabilityService::class)->assert($car, $start, $end);
            $agreement = $car->company->agreements()->whereNull('superseded_at')->latest('id')->firstOrFail();
            $quote = $this->price($car, $start, $end);
            $days = $quote['days'];
            $rental = Money::minor($quote['rental']);
            $total = Money::minor($quote['total']);
            if (isset($data['accepted_total']) && Money::minor((string) $data['accepted_total']) !== $total) {
                throw ValidationException::withMessages(['accepted_total' => 'The price changed. Review the updated quote before booking.']);
            }
            $booking = new Booking;
            $booking->forceFill([
                'booking_reference' => 'YC-'.Str::ulid(), 'user_id' => $user->id, 'car_id' => $car->id, 'company_agreement_id' => $agreement->id,
                'driver_name' => $data['driver_name'], 'driver_email' => $user->email, 'driver_phone' => $data['driver_phone'], 'driver_license_number' => $data['driver_license_number'],
                'pickup_city' => $car->pickup_city, 'pickup_location' => $car->pickup_location, 'start_at' => $start, 'end_at' => $end, 'rental_days' => $days, 'turnover_minutes' => config('rental.turnover_minutes'),
                'daily_price' => $car->daily_price, 'rental_amount' => Money::decimal($rental), 'insurance_amount' => '0.000', 'insurance_excess' => $car->insurance_excess, 'fees_amount' => $car->mandatory_fee, 'deposit_amount' => $car->deposit_amount, 'total_price' => Money::decimal($total),
                'commission_rate' => $agreement->commission_rate, 'commission_amount' => Money::decimal(Money::percentage($rental, $agreement->commission_rate)), 'currency' => 'JOD', 'status' => 'pending', 'expires_at' => now()->addMinutes(config('rental.response_minutes')),
                'terms_version' => config('rental.terms_version'), 'terms_accepted_at' => now(), 'rental_terms_snapshot' => ['fuel_policy' => $car->fuel_policy, 'mileage_limit' => $car->mileage_limit, 'insurance' => $car->insurance_description, 'deposit_collection' => config('rental.deposit_collection'), 'cancellation' => config('rental.cancellation')],
            ]);
            $booking->save();
            $this->history($booking, null, 'pending', $user->id);

            return $booking;
        }, 3);
    }

    public function price(Car $car, Carbon $start, Carbon $end): array
    {
        if ($end->lte($start) || $start->diffInDays($end) > 365) {
            throw ValidationException::withMessages(['end_at' => 'Choose a valid rental period.']);
        }
        $days = max(1, (int) ceil($start->diffInSeconds($end) / 86400));
        $rental = Money::minor($car->daily_price) * $days;
        $total = $rental + Money::minor($car->mandatory_fee);
        if ($total > 99999999) {
            throw ValidationException::withMessages(['car_id' => 'Rental total exceeds ledger limit.']);
        }

        return ['days' => $days, 'daily' => $car->daily_price, 'rental' => Money::decimal($rental), 'fees' => $car->mandatory_fee, 'total' => Money::decimal($total), 'deposit' => $car->deposit_amount, 'excess' => $car->insurance_excess];
    }

    public function transition(Booking $booking, string $next, ?User $actor = null, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $next, $actor, $reason) {
            $car = Car::withTrashed()->lockForUpdate()->findOrFail($booking->car_id);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $previous = $booking->status->value;
            $allowed = ['pending' => ['awaiting_payment', 'rejected', 'cancelled', 'expired'], 'awaiting_payment' => ['cancelled', 'expired'], 'confirmed' => ['active', 'cancelled', 'no_show'], 'active' => ['completed']];
            if (! in_array($next, $allowed[$previous] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'This booking transition is not allowed.']);
            }
            if ($next === 'expired') {
                abort_if(! $booking->expires_at || $booking->expires_at->isFuture(), 422);
            } else {
                abort_unless($actor, 403);
                $manager = $actor->role->value === 'admin' || $car->company->owner_id === $actor->id;
                abort_unless($manager || ($next === 'cancelled' && $booking->user_id === $actor->id), 403);
                if (in_array($previous, ['pending', 'awaiting_payment']) && $booking->expires_at->isPast()) {
                    throw ValidationException::withMessages(['status' => 'Booking deadline has passed.']);
                }
            }
            if ($next === 'awaiting_payment') {
                abort_unless($actor && $car->company->owner_id === $actor->id, 403, 'Only the rental company can approve.');
                abort_if($booking->start_at->lte(now()->addMinutes(config('rental.payment_minutes'))), 422, 'Not enough time remains before pickup.');
                app(AvailabilityService::class)->assert($car, $booking->start_at, $booking->end_at, $booking->id);
            }
            if ($next === 'active') {
                abort_unless(app(AvailabilityService::class)->free($car, $booking->start_at, $booking->end_at, $booking->id), 422, 'A conflicting rental or block exists.');
            }
            if ($next === 'awaiting_payment') {
                $booking->approved_by = $actor->id;
                $booking->approved_at = now();
                $booking->expires_at = now()->addMinutes(config('rental.payment_minutes'));
            }
            if ($next === 'rejected') {
                if (! $reason) {
                    throw ValidationException::withMessages(['reason' => 'A rejection reason is required.']);
                }$booking->rejected_by = $actor->id;
                $booking->rejected_at = now();
                $booking->rejection_reason = $reason;
            }
            if ($next === 'cancelled') {
                $booking->cancelled_by = $actor->id;
                $booking->cancelled_at = now();
                $booking->cancellation_reason = $reason;
                $booking->cancellation_fee = Money::decimal($this->cancellationFee($booking, $actor));
            }
            if ($next === 'active') {
                abort_if(now()->lt($booking->start_at) || now()->gte($booking->end_at), 422, 'Pickup must occur during the rental period.');
                $this->requireInspection($booking, 'pickup');
                $booking->picked_up_at = now();
            }
            if ($next === 'no_show') {
                abort_if(now()->lt($booking->start_at->copy()->addMinutes(config('rental.no_show_grace_minutes'))), 422, 'Pickup grace period has not ended.');
                $booking->cancellation_fee = Money::decimal(min(Money::minor($booking->daily_price), Money::minor($booking->total_price)));
            }
            if ($next === 'completed') {
                $this->requireInspection($booking, 'return');
                $booking->returned_at = now();
            }
            $booking->status = $next;
            $booking->save();
            $this->history($booking, $previous, $next, $actor?->id, $reason);
            if (in_array($next, ['cancelled', 'no_show'])) {
                app(PaymentService::class)->queueEligibleRefund($booking, 'Booking '.$next, $actor->id);
            }

            return $booking;
        }, 3);
    }

    public function confirmPaidLocked(Booking $booking, ?Carbon $paidAt = null): bool
    {
        if ($booking->status->value !== 'awaiting_payment' || ! $booking->expires_at || ($paidAt ?? now())->gt($booking->expires_at) || $booking->start_at->lte(now())) {
            return false;
        }
        $availability = app(AvailabilityService::class);
        $car = $booking->car;
        if (! $availability->eligible($car, $booking->end_at) || ! $availability->free($car, $booking->start_at, $booking->end_at, $booking->id)) {
            return false;
        }
        $booking->status = 'confirmed';
        $booking->confirmed_at = now();
        $booking->expires_at = null;
        $booking->save();
        $this->history($booking, 'awaiting_payment', 'confirmed', null);

        return true;
    }

    private function requireInspection(Booking $booking, string $type): void
    {
        abort_unless($booking->inspections()->where('type', $type)->where(fn ($q) => $q->where('status', 'confirmed')->orWhere(fn ($review) => $review->where('status', 'disputed')->whereNotNull('reviewed_by')->whereNotNull('reviewed_at')->whereNotNull('review_notes')))->whereHas('images')->exists(), 422, 'Both parties must confirm the '.$type.' inspection or an admin must document the disputed inspection first.');
    }

    public function cancellationFee(Booking $booking, User $actor): int
    {
        if ($booking->status->value !== 'confirmed' || $actor->id !== $booking->user_id) {
            return 0;
        }
        $hours = now()->diffInHours($booking->start_at, false);
        if ($hours >= 48 || ($hours > 24 && $booking->confirmed_at->gte(now()->subHours(4)))) {
            return 0;
        }

        $policy = $booking->rental_terms_snapshot['cancellation'] ?? config('rental.cancellation');

        return Money::percentage(Money::minor($booking->total_price), $hours >= 24 ? $policy['middle_percent'] : $policy['late_percent']);
    }

    private function history(Booking $booking, ?string $from, string $to, ?int $actor, ?string $reason = null): void
    {
        $history = new BookingStatusHistory;
        $history->forceFill(['booking_id' => $booking->id, 'changed_by' => $actor, 'from_status' => $from, 'to_status' => $to, 'reason' => $reason]);
        $history->save();
        app(ActivityLogService::class)->record('booking.'.$to, $booking, $actor);
    }
}
