<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    /** Reseller; status approved butuh level (default Bronze dari AccountSeeder atau dibuat baru). */
    public function reseller(string $status = 'approved', float $discount = 10): static
    {
        return $this->state(fn () => [
            'role' => 'reseller',
            'reseller_status' => $status,
            'reseller_level_id' => $status === 'approved'
                ? \App\Models\ResellerLevel::firstOrCreate(['discount_percent' => $discount], ['name' => "Level {$discount}%"])->id
                : null,
            'approved_at' => $status === 'approved' ? now() : null,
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
