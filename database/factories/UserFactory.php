<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => '$2y$10$90IXUNpkjO0rOQ5byMi.Ye4oKoEa.P4kH7L.pY.w5vj9A6p7KxIu.', // password
            'remember_token' => Str::random(10),
        ];
    }
}
