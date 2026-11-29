<?php

namespace Tests\Feature;

use App\Models\BookingInspection;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class PassportTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_reviews_require_completed_owned_booking_and_are_unique(): void
    {
        $car = $this->eligibleCar();
        $user = User::factory()->create();
        $booking = app(BookingService::class)->create($user, $this->bookingData($car));
        $this->actingAs($user)->postJson('/api/v1/bookings/'.$booking->id.'/review', ['rating' => 5])->assertUnprocessable();
        $booking->status = 'completed';
        $booking->save();
        $this->actingAs(User::factory()->create())->postJson('/api/v1/bookings/'.$booking->id.'/review', ['rating' => 5])->assertForbidden();
        $this->actingAs($user)->postJson('/api/v1/bookings/'.$booking->id.'/review', ['rating' => 5, 'comment' => 'Synthetic review'])->assertCreated();
        $this->postJson('/api/v1/bookings/'.$booking->id.'/review', ['rating' => 5])->assertUnprocessable();
    }

    public function test_inspection_confirmations_lock_evidence_and_require_both_parties(): void
    {
        Storage::fake('local');
        $car = $this->eligibleCar();
        $customer = User::factory()->create();
        $booking = app(BookingService::class)->create($customer, $this->bookingData($car));
        $booking->status = 'confirmed';
        $booking->save();
        $data = ['type' => 'pickup', 'odometer_km' => 12000, 'fuel_level' => 90, 'condition_notes' => 'Synthetic condition'];
        $url = '/api/v1/bookings/'.$booking->id.'/inspections';
        $id = $this->actingAs($car->company->owner)->postJson($url, $data)->assertOk()->json('data.id');
        $this->postJson('/api/v1/inspections/'.$id.'/images', ['image' => UploadedFile::fake()->image('evidence.jpg'), 'angle' => 'front'])->assertCreated();
        $this->postJson('/api/v1/inspections/'.$id.'/confirm', ['action' => 'confirm'])->assertOk();
        $this->postJson($url, $data)->assertUnprocessable();
        $this->actingAs($customer)->postJson('/api/v1/inspections/'.$id.'/confirm', ['action' => 'confirm'])->assertOk();
        $this->assertSame('confirmed', BookingInspection::find($id)->status->value);
        $this->get('/bookings/'.$booking->id.'/passport')->assertOk();
    }
}
