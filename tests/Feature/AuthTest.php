<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US-01 (sign-up), US-02 (borrower login/logout), US-03 (owner login/logout).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase; // a fresh, empty database for every test

    public function test_borrower_can_register_and_is_logged_in_directly(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'سامر',
            'mobile' => '0912345678',
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.mobile', '0912345678')
            ->assertJsonPath('data.user.role', 'borrower')
            ->assertJsonStructure(['message', 'data' => ['user', 'token']]);

        // The token works right away.
        $this->withToken($response->json('data.token'))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.mobile', '0912345678');
    }

    public function test_register_cannot_create_an_owner(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Hacker',
            'mobile' => '0912345678',
            'password' => 'secret123',
            'role' => 'owner',
        ])->assertCreated()->assertJsonPath('data.user.role', 'borrower');
    }

    public function test_mobile_must_be_10_digits_starting_with_09(): void
    {
        foreach (['0812345678', '091234567', '09123456789', 'abcdefghij'] as $mobile) {
            $this->postJson('/api/register', [
                'name' => 'سامر',
                'mobile' => $mobile,
                'password' => 'secret123',
            ])->assertUnprocessable()
                ->assertJsonPath('errors.mobile.0', __('messages.mobile_format'));
        }
    }

    public function test_mobile_must_be_unique(): void
    {
        User::factory()->create(['mobile' => '0912345678']);

        $this->postJson('/api/register', [
            'name' => 'سامر',
            'mobile' => '0912345678',
            'password' => 'secret123',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.mobile.0', __('messages.mobile_taken'));
    }

    public function test_password_needs_at_least_8_characters_and_errors_are_in_arabic(): void
    {
        $this->postJson('/api/register', [
            'name' => '',
            'mobile' => '0912345678',
            'password' => 'short',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'password'])
            ->assertJsonPath('errors.name.0', 'حقل الاسم مطلوب.')
            ->assertJsonPath('errors.password.0', 'يجب أن يتكون كلمة السر من 8 أحرف على الأقل.');
    }

    public function test_borrower_can_log_in(): void
    {
        User::factory()->create(['mobile' => '0912345678', 'password' => 'secret123']);

        $this->postJson('/api/login', ['mobile' => '0912345678', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_wrong_password_returns_401_with_the_generic_message(): void
    {
        User::factory()->create(['mobile' => '0912345678', 'password' => 'secret123']);

        $this->postJson('/api/login', ['mobile' => '0912345678', 'password' => 'wrong-pass'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'رقم الموبايل أو كلمة السر غير صحيح.']);
    }

    public function test_unknown_mobile_returns_the_same_generic_message(): void
    {
        $this->postJson('/api/login', ['mobile' => '0999999999', 'password' => 'secret123'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'رقم الموبايل أو كلمة السر غير صحيح.']);
    }

    public function test_after_logout_the_token_no_longer_works(): void
    {
        User::factory()->create(['mobile' => '0912345678', 'password' => 'secret123', 'fcm_token' => 'abc']);
        $token = $this->postJson('/api/login', ['mobile' => '0912345678', 'password' => 'secret123'])->json('data.token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // Forget the user Laravel cached during the previous request.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/categories')
            ->assertUnauthorized()
            ->assertExactJson(['message' => __('messages.unauthenticated')]);

        $this->assertNull(User::where('mobile', '0912345678')->first()->fcm_token);
    }

    public function test_inner_pages_need_a_token(): void
    {
        $this->getJson('/api/books')->assertUnauthorized();
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson('/api/dashboard/orders')->assertUnauthorized();
    }

    public function test_owner_logs_in_to_the_dashboard_with_mobile_and_password(): void
    {
        User::factory()->owner()->create(['mobile' => '0900000000', 'password' => 'owner12345']);

        $this->postJson('/api/owner/login', ['mobile' => '0900000000', 'password' => 'owner12345'])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'owner');
    }

    public function test_accounts_are_separated_between_app_and_dashboard(): void
    {
        User::factory()->owner()->create(['mobile' => '0900000000', 'password' => 'owner12345']);
        User::factory()->create(['mobile' => '0912345678', 'password' => 'secret123']);

        // The owner can't use the borrower login, and the other way round.
        $this->postJson('/api/login', ['mobile' => '0900000000', 'password' => 'owner12345'])->assertUnauthorized();
        $this->postJson('/api/owner/login', ['mobile' => '0912345678', 'password' => 'secret123'])->assertUnauthorized();
    }

    public function test_seeded_owner_account_exists(): void
    {
        $this->seed();

        $this->postJson('/api/owner/login', [
            'mobile' => config('library.owner.mobile'),
            'password' => config('library.owner.password'),
        ])->assertOk();
    }

    public function test_borrower_cannot_call_owner_routes_and_owner_cannot_call_borrower_routes(): void
    {
        $this->actingAsBorrower();
        $this->getJson('/api/dashboard/orders')
            ->assertForbidden()
            ->assertExactJson(['message' => __('messages.forbidden')]);

        $this->actingAsOwner();
        $this->getJson('/api/cart')->assertForbidden();
    }
}
