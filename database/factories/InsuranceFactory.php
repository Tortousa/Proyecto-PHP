<?php

namespace Database\Factories;

use App\Models\Insurance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Insurance>
 */
class InsuranceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'        => strtoupper($this->faker->unique()->lexify('SEG???')),
            'name'        => 'Insurance ' . $this->faker->word(),
            'description' => $this->faker->sentence(),
            'daily_price' => $this->faker->randomElement([0, 9, 15, 22]),
            'deductible'  => $this->faker->randomElement([0, 300, 600, 1000]),
            'is_active'   => true,
        ];
    }
}
