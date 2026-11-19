<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->numerify('##########'),
            'rol' => User::CUSTOMER,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['rol' => User::ADMIN, 'branch_id' => null]);
    }

    // Empleados de sucursal: si no se indica branch_id se crea/usa una sucursal
    public function manager(): static
    {
        return $this->staff(User::MANAGER);
    }

    public function agent(): static
    {
        return $this->staff(User::AGENT);
    }

    public function mechanic(): static
    {
        return $this->staff(User::MECHANIC);
    }

    private function staff(string $rol): static
    {
        return $this->state(fn (array $attributes) => [
            'rol'       => $rol,
            'branch_id' => $attributes['branch_id'] ?? Branch::factory(),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
