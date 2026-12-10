<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'role_id' => fn () => Role::query()->firstOrCreate(
                ['name' => Role::DESTINATION_MANAGER],
                ['display_name' => 'Destination Manager', 'description' => 'Manages destinations, plans, and monitoring']
            )->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function withRole(string $roleName): static
    {
        return $this->state(function () use ($roleName) {
            $display = match ($roleName) {
                Role::ADMINISTRATOR => 'Administrator',
                Role::SPATIAL_ANALYST => 'Spatial Analyst',
                Role::DESTINATION_MANAGER => 'Destination Manager',
                Role::DECISION_MAKER => 'Decision Maker',
                default => ucfirst(str_replace('_', ' ', $roleName)),
            };

            $role = Role::query()->firstOrCreate(
                ['name' => $roleName],
                ['display_name' => $display]
            );

            return ['role_id' => $role->id];
        });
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
