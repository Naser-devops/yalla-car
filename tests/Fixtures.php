<?php

namespace Tests;

use App\Models\Car;
use App\Models\CarDocument;
use App\Models\CompanyAgreement;
use App\Models\CompanyDocument;

trait Fixtures
{
    protected function eligibleCar(): Car
    {
        $car = Car::factory()->create(['status' => 'active', 'verification_status' => 'verified']);
        $company = $car->company;
        $company->status = 'approved';
        $company->save();
        foreach (['company_registration', 'business_license', 'transport_license', 'signatory_id', 'bank_proof'] as $type) {
            $doc = new CompanyDocument;
            $doc->forceFill(['company_id' => $company->id, 'type' => $type, 'file_path' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1, 'issued_at' => today()->subYear(), 'expires_at' => today()->addYears(2), 'status' => 'verified']);
            $doc->save();
        }
        foreach (['vehicle_registration', 'insurance_policy'] as $type) {
            $doc = new CarDocument;
            $doc->forceFill(['car_id' => $car->id, 'type' => $type, 'file_path' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1, 'issued_at' => today()->subYear(), 'expires_at' => today()->addYears(2), 'status' => 'verified']);
            $doc->save();
        }
        $agreement = new CompanyAgreement;
        $agreement->forceFill(['company_id' => $company->id, 'accepted_by' => $company->owner_id, 'agreement_version' => 'test-v1', 'commission_rate' => '10.00', 'document_path' => 'fixture.txt', 'document_hash' => hash('sha256', 'fixture'), 'accepted_at' => now()]);
        $agreement->save();

        return $car->refresh();
    }

    protected function bookingData(Car $car): array
    {
        return ['car_id' => $car->id, 'start_at' => now()->addDays(5)->format('Y-m-d\TH:i:sP'), 'end_at' => now()->addDays(7)->addMinute()->format('Y-m-d\TH:i:sP'), 'driver_name' => 'Synthetic Driver', 'driver_phone' => '0790000000', 'driver_license_number' => 'SYNTHETIC-ONLY', 'terms' => true];
    }
}
