<?php

namespace Database\Factories;

use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'slug'     => Str::slug($name, '_'),
            'name'     => ucfirst($name),
            'category' => $this->faker->randomElement(array_keys(Feature::CATEGORIES)),
        ];
    }
}
