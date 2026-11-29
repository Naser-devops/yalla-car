<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class BookingTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_server_prices_ceil_days_and_prevents_conflicting_reservations(): void
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $this->actingAs($user);
        $data = $this->bookingData($car);
        $this->postJson('/api/v1/bookings', $data + ['total_price' => '0.001'])->assertUnprocessable();
        $response = $this->postJson('/api/v1/bookings', $data)->assertCreated()->assertJsonPath('data.rental_days', 3)->assertJsonPath('data.total_price', '78.500')->assertJsonMissingPath('data.driver_license_number');
        $booking = Booking::findOrFail($response->json('data.id'));
        $this->assertSame(1, $booking->histories()->count());
        $this->postJson('/api/v1/bookings', $data)->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => 'company']))->patchJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'awaiting_payment'])->assertForbidden();
        $this->actingAs($car->company->owner)->patchJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'awaiting_payment'])->assertOk();
        $this->patchJson('/api/v1/bookings/'.$booking->id.'/status', ['status' => 'completed'])->assertUnprocessable();
        $this->assertSame(2, $booking->histories()->count());
    }

    public function test_expired_requests_release_availability_and_document_expiration_blocks_bookings(): void
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $service = app(BookingService::class);
        $booking = $service->create($user, $this->bookingData($car));
        $booking->expires_at = now()->subMinute();
        $booking->save();
        $service->transition($booking, 'expired');
        $this->assertSame('expired', $booking->fresh()->status->value);
        $this->actingAs($user)->postJson('/api/v1/bookings', $this->bookingData($car))->assertCreated();
        $car->documents()->update(['expires_at' => today()->subDay()]);
        $this->get('/cars')->assertOk()->assertDontSee('DEMO-CAR');
    }

    public function test_company_cannot_edit_another_fleet_and_blocks_overlap(): void
    {
        $car = $this->eligibleCar();
        $this->actingAs(User::factory()->create(['role' => 'company']))->patchJson('/api/v1/company/cars/'.$car->id, ['daily_price' => '1.000'])->assertForbidden();
        $data = $this->bookingData($car);
        app(BookingService::class)->create(User::factory()->create(), $data);
        $this->actingAs($car->company->owner)->postJson('/api/v1/company/cars/'.$car->id.'/blocks', ['start_at' => $data['start_at'], 'end_at' => $data['end_at'], 'type' => 'maintenance'])->assertUnprocessable();
    }
}
