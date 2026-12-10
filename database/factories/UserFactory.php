<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Used exclusively by the automated test-suite (never by the seeders).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+92 300 '.fake()->numerify('#######'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Resident,
            'is_approved' => true,
            'approved_at' => now(),
            'is_active' => true,
            'can_submit_duplicates' => false,
            'locale' => 'en',
            'remember_token' => Str::random(10),
        ];
    }

    public function resident(?int $locationId = null, ?string $house = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Resident,
            'location_id' => $locationId,
            'house_no' => $house ?? fake()->bothify('##-?'),
        ]);
    }

    public function staff(): static
    {
        return $this->state(fn () => ['role' => UserRole::Staff, 'designation' => 'Technician']);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function unapproved(): static
    {
        return $this->state(fn () => ['is_approved' => false, 'approved_at' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
