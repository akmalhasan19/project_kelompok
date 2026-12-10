<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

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
            'email' => fake()->unique()->userName().'@students.untidar.ac.id',
            'phone' => fake()->numerify('08##########'),
            'nim_nip' => fake()->numerify('##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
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

    /**
     * Create the user with the Admin role.
     */
    public function admin(): static
    {
        return $this->withRole('Admin');
    }

    /**
     * Create the user with the Manager role.
     */
    public function manager(): static
    {
        return $this->withRole('Manager');
    }

    /**
     * Create the user with the CanteenStaff role.
     */
    public function canteenStaff(): static
    {
        return $this->withRole('CanteenStaff');
    }

    /**
     * Create the user with the regular User role.
     */
    public function user(): static
    {
        return $this->withRole('User');
    }

    /**
     * Assign an existing (or newly created) role after the user is stored.
     */
    protected function withRole(string $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignRole(Role::findOrCreate($role, 'web'));
        });
    }
}
