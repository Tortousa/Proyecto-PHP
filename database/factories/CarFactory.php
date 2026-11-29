<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Maker;
use App\Services\CarImageService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Vehículo de la flota. Reutiliza catálogos existentes (marca, tipo, sucursal...) y,
 * si no hay ninguno, los crea, para que la factory funcione sin seeders previos.
 *
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id'    => fn () => Branch::inRandomOrder()->value('id') ?? Branch::factory(),
            'maker_id'     => fn () => Maker::inRandomOrder()->value('id') ?? Maker::factory(),
            'model_id'     => fn (array $attributes) => CarModel::where('maker_id', $attributes['maker_id'])->inRandomOrder()->value('id')
                ?? CarModel::factory()->create(['maker_id' => $attributes['maker_id']])->id,
            'car_type_id'  => fn () => CarType::inRandomOrder()->value('id') ?? CarType::factory(),
            'fuel_type_id' => fn () => FuelType::inRandomOrder()->value('id') ?? FuelType::factory(),
            'year'         => $this->faker->numberBetween(2018, (int) date('Y')),
            'plate'        => $this->faker->unique()->numerify('####') . strtoupper($this->faker->lexify('???')),
            // Bastidor de 17 caracteres sin I, O ni Q (como los VIN reales)
            'vin'          => $this->faker->regexify('[A-HJ-NPR-Z0-9]{17}'),
            'mileage'      => $this->faker->numberBetween(5, 150) * 1000,
            'daily_rate'   => $this->faker->randomElement([29, 35, 45, 55, 69, 89]),
            'deposit'      => $this->faker->randomElement([200, 300, 500]),
            'description'  => $this->faker->paragraph(4),
            'published_at' => $this->faker->optional(0.9)->dateTimeBetween('-1 month', '+1 day'),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['published_at' => now()->subDay()]);
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['published_at' => null]);
    }

    // Asigna entre 3 y 6 características de equipamiento existentes
    public function withFeatures(): static
    {
        return $this->afterCreating(function (Car $car) {
            $ids = Feature::orderBy('id')->pluck('id');
            $car->features()->sync($this->faker->randomElements($ids->all(), min($ids->count(), $this->faker->numberBetween(3, 6))));
        });
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Car $car) {
            // Cargamos el maker para que el servicio genere una URL con la marca real
            $car->load('maker');
            $car->images()->create([
                'image_path' => app(CarImageService::class)->placeholder($car),
                'position'   => 1,
            ]);
        });
    }
}
