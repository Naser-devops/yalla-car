<?php

namespace App\Services;

use App\Models\Car;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class AvailabilityService
{
    public function eligible(Car $car, CarbonInterface $end): bool
    {
        $company = $car->company;
        $check = app(VerificationService::class);

        return ! $car->trashed() && $car->status->value === 'active' && $car->verification_status->value === 'verified'
            && $company && ! $company->trashed() && $company->status->value === 'approved'
            && $company->owner && ! $company->owner->trashed() && $company->owner->status->value === 'active'
            && $check->company($company, $end->copy()->timezone('Asia/Amman')->toDateString()) && $check->car($car, $end->copy()->timezone('Asia/Amman')->toDateString())
            && ($company->relationLoaded('agreements') ? $company->agreements->contains(fn ($agreement) => ! $agreement->superseded_at) : $company->agreements()->whereNull('superseded_at')->exists());
    }

    public function free(Car $car, CarbonInterface $start, CarbonInterface $end, ?int $except = null): bool
    {
        $buffer = (int) config('rental.turnover_minutes');
        if ($car->relationLoaded('bookings') && $car->relationLoaded('unavailabilities')) {
            foreach ($car->bookings as $booking) {
                if ($booking->id === $except) {
                    continue;
                }
                $status = $booking->status->value;
                if (! in_array($status, ['confirmed', 'active', 'completed']) && ! (in_array($status, ['pending', 'awaiting_payment']) && $booking->expires_at?->isFuture())) {
                    continue;
                }
                if ($status === 'active' && ! $booking->returned_at && $booking->end_at->isPast()) {
                    return false;
                }
                $effectiveEnd = $booking->returned_at && $booking->returned_at->gt($booking->end_at) ? $booking->returned_at : $booking->end_at;
                if ($booking->start_at->lt($end->copy()->addMinutes($buffer)) && $effectiveEnd->copy()->addMinutes($booking->turnover_minutes)->gt($start)) {
                    return false;
                }
            }

            return ! $car->unavailabilities->contains(fn ($block) => $block->start_at->lt($end->copy()->addMinutes($buffer)) && $block->end_at->gt($start->copy()->subMinutes($buffer)));
        }
        $occupied = $car->bookings()->when($except, fn ($q) => $q->where('id', '!=', $except))->where(function ($q) {
            $q->whereIn('status', ['confirmed', 'active', 'completed'])->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'awaiting_payment'])->where('expires_at', '>', now()));
        })->where(function ($q) use ($start, $end, $buffer) {
            $q->where(fn ($q) => $q->where('start_at', '<', $end->copy()->addMinutes($buffer))->whereRaw('DATE_ADD(GREATEST(end_at, COALESCE(returned_at, end_at)), INTERVAL turnover_minutes MINUTE) > ?', [$start->format('Y-m-d H:i:s')]))
                ->orWhere(fn ($q) => $q->where('status', 'active')->whereNull('returned_at')->where('end_at', '<', now()));
        })->exists();

        return ! $occupied && ! $car->unavailabilities()->where('start_at', '<', $end->copy()->addMinutes($buffer))->where('end_at', '>', $start->copy()->subMinutes($buffer))->exists();
    }

    public function assert(Car $car, CarbonInterface $start, CarbonInterface $end, ?int $except = null): void
    {
        if (! $this->eligible($car, $end) || ! $this->free($car, $start, $end, $except)) {
            throw ValidationException::withMessages(['car_id' => 'Vehicle is not eligible or available for this period.']);
        }
    }
}
