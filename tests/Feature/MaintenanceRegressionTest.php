<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Services\RentalPeriod;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class MaintenanceRegressionTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_quote_and_booking_use_identical_dates_and_price(): void
    {
        $car = $this->eligibleCar();
        $data = $this->bookingData($car);
        $pickup = RentalPeriod::local(\Carbon\Carbon::parse($data['start_at']));
        $return = RentalPeriod::local(\Carbon\Carbon::parse($data['end_at']));
        $quote = $this->getJson('/cars/'.$car->id.'/quote?'.http_build_query(['pickup' => $pickup, 'return' => $return]))->assertOk()->json();
        $data['start_at'] = RentalPeriod::parse($pickup)->format('Y-m-d\TH:i:sP');
        $data['end_at'] = RentalPeriod::parse($return)->format('Y-m-d\TH:i:sP');
        $this->actingAs(User::factory()->create())->postJson('/api/v1/bookings', $data)->assertCreated()->assertJsonPath('data.total_price', $quote['total'])->assertJsonPath('data.rental_days', $quote['days']);
    }

    public function test_only_owner_can_approve_and_unconfirmed_inspection_blocks_pickup(): void
    {
        $car = $this->eligibleCar();
        $booking = app(BookingService::class)->create(User::factory()->create(), $this->bookingData($car));
        $url = '/api/v1/bookings/'.$booking->id.'/status';
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patchJson($url, ['status' => 'awaiting_payment'])->assertForbidden();
        $this->actingAs($car->company->owner)->patchJson($url, ['status' => 'awaiting_payment'])->assertOk();
        $booking->refresh();
        $booking->forceFill(['status' => 'confirmed', 'start_at' => now()->subMinute(), 'end_at' => now()->addDay()])->save();
        $this->patchJson($url, ['status' => 'active'])->assertUnprocessable();
        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_booking_context_is_restored_after_login(): void
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $target = '/booking?car='.$car->id.'&pickup='.now()->addDays(3)->toDateString().'&return='.now()->addDays(5)->toDateString();
        $this->get($target)->assertRedirect('/login');
        $response = $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->assertStringStartsWith('/booking?', $response->json('redirect'));
        $this->assertStringContainsString('car='.$car->id, $response->json('redirect'));
    }
}
