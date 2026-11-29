<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return ['owner_id' => User::factory()->state(['role' => 'company']), 'name' => 'Synthetic Rental Company', 'registration_number' => fake()->unique()->numerify('DEMO-########'), 'founded_year' => 2020, 'declared_fleet_size' => 3, 'email' => fake()->unique()->safeEmail(), 'phone' => '0790000000', 'city' => 'amman', 'address' => 'Synthetic address, Amman', 'status' => 'pending'];
    }
}
