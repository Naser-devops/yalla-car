<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Company;
use App\Models\Feature;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo seeding is local/testing only.');
        }
        DB::transaction(function () {
            foreach (['admin', 'company', 'customer'] as $role) {
                if (User::where('email', $role.'@yalla.test')->exists()) {
                    continue;
                }
                $user = new User(['name' => 'Yalla Car '.ucfirst($role), 'email' => $role.'@yalla.test', 'phone' => '0790000000', 'password' => 'YallaDemo!2026']);
                $user->role = $role;
                $user->save();
            }
            $owner = User::where('email', 'company@yalla.test')->firstOrFail();
            $company = Company::where('registration_number', 'DEMO-COMPANY-001')->first();
            if (! $company) {
                $company = new Company(['registration_number' => 'DEMO-COMPANY-001', 'name' => 'Yalla Car Rentals', 'founded_year' => 2020, 'declared_fleet_size' => 3, 'email' => 'company@yalla.test', 'phone' => '0790000000', 'city' => 'amman', 'address' => 'Amman, Jordan']);
                $company->owner()->associate($owner);
                $company->save();
            }
            if (! $company->cars()->exists()) {
                Car::factory()->create(['company_id' => $company->id, 'registration_number' => 'DEMO-CAR-001']);
            }
            foreach (['air-conditioning', 'bluetooth', 'child-seat'] as $slug) {
                Feature::firstOrCreate(['slug' => $slug], ['name_en' => ucwords(str_replace('-', ' ', $slug)), 'name_ar' => $slug]);
            }
        });
    }
}
