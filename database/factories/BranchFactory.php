<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\City;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code'      => 'SUC' . $this->faker->unique()->numerify('###'),
            'name'      => 'Segunda Marcha ' . $this->faker->city(),
            'city_id'   => fn () => City::inRandomOrder()->value('id')
                ?? City::factory()->create(['state_id' => State::factory()->create()->id])->id,
            'address'   => $this->faker->streetAddress(),
            'phone'     => $this->faker->numerify('9########'),
            'email'     => $this->faker->unique()->companyEmail(),
            'opens_at'  => '09:00:00',
            'closes_at' => '20:00:00',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
