<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\CarDocument;
use App\Models\CarImage;
use App\Models\Company;
use App\Models\CompanyAgreement;
use App\Models\CompanyDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \RuntimeException('Local synthetic demo only.');
        }
        $this->call(DemoSeeder::class);
        DB::transaction(function () {
            $company = Company::where('registration_number', 'DEMO-COMPANY-001')->firstOrFail();
            $file = 'demo/synthetic-proof.txt';
            $contents = 'SYNTHETIC ACADEMIC FIXTURE. Not a real license or identity document.';
            Storage::disk('local')->put($file, $contents);
            foreach (['company_registration', 'business_license', 'transport_license', 'signatory_id', 'bank_proof'] as $type) {
                if ($company->documents()->where('type', $type)->exists()) {
                    continue;
                }$doc = new CompanyDocument;
                $doc->forceFill(['company_id' => $company->id, 'type' => $type, 'file_path' => $file, 'mime_type' => 'text/plain', 'file_size' => strlen($contents), 'issued_at' => today(), 'expires_at' => today()->addYear(), 'status' => 'verified']);
                $doc->save();
            }
            if (! $company->agreements()->exists()) {
                $text = 'SYNTHETIC academic agreement. 10% rental commission; no payouts.';
                $path = 'demo/synthetic-agreement.txt';
                Storage::disk('local')->put($path, $text);
                $agreement = new CompanyAgreement;
                $agreement->forceFill(['company_id' => $company->id, 'accepted_by' => $company->owner_id, 'agreement_version' => 'synthetic-demo-v1', 'commission_rate' => '10.00', 'document_path' => $path, 'document_hash' => hash('sha256', $text), 'accepted_at' => now()]);
                $agreement->save();
            }
            $company->status = 'approved';
            $company->save();
            $car = Car::where('registration_number', 'DEMO-CAR-001')->firstOrFail();
            foreach (['vehicle_registration', 'insurance_policy'] as $type) {
                if ($car->documents()->where('type', $type)->exists()) {
                    continue;
                }$doc = new CarDocument;
                $doc->forceFill(['car_id' => $car->id, 'type' => $type, 'file_path' => $file, 'mime_type' => 'text/plain', 'file_size' => strlen($contents), 'issued_at' => today(), 'expires_at' => today()->addYear(), 'status' => 'verified']);
                $doc->save();
            }
            $car->status = 'active';
            $car->verification_status = 'verified';
            $car->description = 'Available for rental through Yalla Car.';
            $car->save();
            if (! $car->images()->exists()) {
                $path = 'cars/demo-corolla.jpg';
                Storage::disk('public')->put($path, file_get_contents(public_path('assets/images/toyota-corolla-2023.jpg')));
                $image = new CarImage;
                $image->forceFill(['car_id' => $car->id, 'path' => $path, 'image_type' => 'gallery', 'position' => 1, 'alt_text' => 'Toyota Corolla']);
                $image->save();
            }
        });
    }
}
