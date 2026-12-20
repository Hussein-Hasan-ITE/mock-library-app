<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * US-03: the library owner's account. There is no sign-up page for the
 * owner; this seeder is the only way the account is created.
 * Its login is set in .env (OWNER_MOBILE / OWNER_PASSWORD) and written in
 * README.md so the team can use it in testing and in the interview.
 */
class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $owner = config('library.owner');

        // firstOrNew + save only when new: re-running the seeder never
        // resets a password the owner may have changed.
        $user = User::firstOrNew(['mobile' => $owner['mobile']]);

        if (! $user->exists) {
            $user->fill(['name' => $owner['name'], 'password' => $owner['password']]);
            $user->role = UserRole::Owner; // role isn't mass-assignable on purpose
            $user->save();
        }
    }
}
