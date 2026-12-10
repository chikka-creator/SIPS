<?php

namespace Database\Factories;

use App\Enums\UserRole;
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
            'username' => fake()->unique()->userName(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Osis,
            'nip' => null,
            'phone' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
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

    public function withRole(UserRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }

    public function osis(): static
    {
        return $this->withRole(UserRole::Osis);
    }

    public function pembinaOsis(): static
    {
        return $this->withRole(UserRole::PembinaOsis);
    }

    public function pembinaEkskul(): static
    {
        return $this->withRole(UserRole::PembinaEkskul);
    }

    public function wakaKesiswaan(): static
    {
        return $this->withRole(UserRole::WakaKesiswaan);
    }

    public function kepalaSekolah(): static
    {
        return $this->withRole(UserRole::KepalaSekolah);
    }

    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
