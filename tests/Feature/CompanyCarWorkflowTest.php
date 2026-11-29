<?php

namespace Tests\Feature;

use App\Models\CarDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class CompanyCarWorkflowTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_company_can_create_validate_upload_and_publish_a_car(): void
    {
        $existingCar = $this->eligibleCar();
        $company = $existingCar->company;
        $owner = $company->owner;
        $registration = 'QA-'.Str::upper(Str::random(12));
        $data = [
            'brand' => 'Honda',
            'model' => 'Civic',
            'year' => 2024,
            'registration_number' => $registration,
            'category' => 'economy',
            'transmission' => 'automatic',
            'fuel_type' => 'hybrid',
            'seats' => 5,
            'daily_price' => '32.500',
            'deposit_amount' => '100.000',
            'insurance_description' => 'Standard coverage',
            'insurance_excess' => '200.000',
            'mandatory_fee' => '2.000',
            'fuel_policy' => 'Full to full',
            'pickup_city' => 'amman',
            'pickup_location' => 'QA test location',
            'status' => 'active',
        ];

        $response = $this->actingAs($owner)
            ->postJson('/api/v1/company/cars', $data)
            ->assertCreated()
            ->assertJsonPath('data.brand', 'Honda')
            ->assertJsonPath('data.verification_status', 'pending');
        $carId = $response->json('data.id');
        $this->assertDatabaseHas('cars', ['id' => $carId, 'company_id' => $company->id, 'registration_number' => $registration]);
        $this->getJson('/api/v1/company/cars')->assertOk()->assertJsonFragment(['brand' => 'Honda', 'model' => 'Civic']);

        $invalid = $data;
        $invalid['registration_number'] = 'QA-INVALID-'.Str::random(8);
        $invalid['daily_price'] = '0';
        $this->postJson('/api/v1/company/cars', $invalid)->assertUnprocessable();
        $this->assertDatabaseMissing('cars', ['registration_number' => $invalid['registration_number']]);

        Storage::fake('public');
        $this->postJson('/api/v1/company/cars/'.$carId.'/images', [
            'image' => UploadedFile::fake()->image('front.jpg', 10, 10),
            'position' => 1,
            'alt_text' => 'Front view',
        ])->assertCreated()->assertJsonMissingPath('data.path');
        $image = DB::table('car_images')->where('car_id', $carId)->value('path');
        $this->assertNotNull($image);
        Storage::disk('public')->assertExists($image);
        $this->assertDatabaseHas('car_images', ['car_id' => $carId, 'path' => $image, 'position' => 1]);

        $this->postJson('/api/v1/company/cars/'.$carId.'/images', [
            'image' => UploadedFile::fake()->create('not-an-image.pdf', 10, 'application/pdf'),
            'position' => 2,
        ])->assertUnprocessable();
        $this->assertDatabaseCount('car_images', 1);

        foreach (['vehicle_registration', 'insurance_policy'] as $type) {
            $document = new CarDocument;
            $document->forceFill([
                'car_id' => $carId,
                'type' => $type,
                'file_path' => 'fixture.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 1,
                'issued_at' => today()->subYear(),
                'expires_at' => today()->addYears(2),
                'status' => 'verified',
            ]);
            $document->save();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patchJson('/api/v1/admin/cars/'.$carId, ['verification_status' => 'verified'])
            ->assertOk();
        $this->get('/cars')->assertOk()->assertSee('Honda Civic');
    }
}
