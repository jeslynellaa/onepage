<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Risk>
 */
class RiskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'reference_no' => 'RR-'.now()->year.'-'.fake()->unique()->numerify('###'),
            'type' => 'risk',
            'description' => fake()->sentence(),
            'status' => 'Open',
            'raised_at' => now(),
        ];
    }
}
