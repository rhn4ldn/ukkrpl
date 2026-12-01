<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => User::ROLE_PEMINJAM,
            'phone' => fake()->numerify('08##########'),
        ];
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }
}
