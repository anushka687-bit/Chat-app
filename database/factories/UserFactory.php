<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        $name = fake()->name();

        return [
            'name' => $name,
            'username' => Str::slug(fake()->unique()->userName(), '_'),
            'profile_name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'age' => fake()->numberBetween(18, 60),
            'gender' => fake()->randomElement(['male', 'female', 'other', 'prefer_not_to_say']),
            'phone_number' => fake()->numerify('##########'),
            'bio' => fake()->optional()->sentence(),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['is_admin' => true]);
    }
}
