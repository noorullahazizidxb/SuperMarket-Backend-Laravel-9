<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'Password123',
        ];
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->forceFill(['role' => Role::Admin])->save());
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role ??= Role::Cashier);
    }
}
