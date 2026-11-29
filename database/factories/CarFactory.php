<?php

namespace Database\Factories;

use App\Models\Car;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class CarFactory extends Factory
{
    protected $model = Car::class;

    public function definition(): array
    {
        return ['company_id' => Company::factory(), 'brand' => 'Toyota', 'model' => 'Corolla', 'year' => 2023, 'registration_number' => fake()->unique()->numerify('DEMO-######'), 'category' => 'economy', 'transmission' => 'automatic', 'fuel_type' => 'hybrid', 'seats' => 5, 'daily_price' => '25.500', 'deposit_amount' => '100.000', 'insurance_description' => 'Demo basic cover', 'insurance_excess' => '200.000', 'mandatory_fee' => '2.000', 'fuel_policy' => 'Full to full', 'pickup_city' => 'amman', 'pickup_location' => 'Synthetic Amman office', 'status' => 'inactive', 'verification_status' => 'pending'];
    }
}
