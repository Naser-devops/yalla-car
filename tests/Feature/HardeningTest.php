<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class HardeningTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_late_return_extends_turnover_after_completion(): void
    {
        $car = $this->eligibleCar();
        $booking = app(BookingService::class)->create(User::factory()->create(), $this->bookingData($car));
        $booking->status = 'completed';
        $booking->returned_at = $booking->end_at->copy()->addHours(5);
        $booking->save();
        $start = $booking->end_at->copy()->addHours(6);
        $end = $start->copy()->addDay();
        $availability = app(AvailabilityService::class);
        $this->assertFalse($availability->free($car, $start, $end));
        $this->assertTrue($availability->free($car, $start->addHour(), $end));
    }

    public function test_cancellation_uses_snapshot_policy(): void
    {
        $car = $this->eligibleCar();
        $customer = User::factory()->create();
        $booking = app(BookingService::class)->create($customer, $this->bookingData($car));
        $booking->status = 'confirmed';
        $booking->confirmed_at = now()->subHours(5);
        $booking->start_at = now()->addHours(30);
        $booking->save();
        config(['rental.cancellation.middle_percent' => '99.00']);
        $this->assertSame(7850, app(BookingService::class)->cancellationFee($booking, $customer));
        $this->assertSame(0, app(BookingService::class)->cancellationFee($booking, $car->company->owner));
    }

    public function test_browser_api_requires_csrf_for_session_requests(): void
    {
        $this->app['env'] = 'local';
        $this->withHeader('Origin', 'http://localhost:8000')->postJson('/login', ['email' => 'x@example.test', 'password' => 'bad'])->assertStatus(419);
    }
}
