<?php

namespace Database\Factories;

use App\Models\Extra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Extra>
 */
class ExtraFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'         => strtoupper($this->faker->unique()->lexify('EXT???')),
            'name'         => ucfirst($this->faker->words(2, true)),
            'description'  => $this->faker->sentence(),
            'pricing_type' => 'per_day',
            'price'        => $this->faker->randomElement([3, 5, 8, 10]),
            'max_quantity' => 1,
            'is_active'    => true,
        ];
    }

    public function perRental(): static
    {
        return $this->state(fn () => ['pricing_type' => 'per_rental']);
    }
}
