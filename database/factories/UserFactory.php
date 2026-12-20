<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Builds fake users for tests and demo data.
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
            // A valid Syrian-style number: 09 followed by 8 digits.
            'mobile' => '09'.fake()->unique()->numerify('########'),
            'password' => static::$password ??= Hash::make('password123'),
        ];
    }

    /** A library owner account. */
    public function owner(): static
    {
        // 'role' isn't fillable, so it's set after the model is made.
        return $this->afterMaking(fn (User $user) => $user->role = UserRole::Owner);
    }

    /** A borrower account (the default role, written explicitly). */
    public function borrower(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = UserRole::Borrower);
    }
}
