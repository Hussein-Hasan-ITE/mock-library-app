<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Log in as a new borrower for the rest of the test.
     * Sanctum::actingAs skips the real token, which keeps tests short.
     */
    protected function actingAsBorrower(array $attributes = []): User
    {
        $user = User::factory()->borrower()->create($attributes);
        Sanctum::actingAs($user);

        return $user;
    }

    protected function actingAsOwner(): User
    {
        $user = User::factory()->owner()->create();
        Sanctum::actingAs($user);

        return $user;
    }
}
