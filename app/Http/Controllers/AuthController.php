<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\DeviceTokenRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * US-01 (sign-up), US-02 (borrower login/logout), US-03 (owner login/logout).
 */
class AuthController extends Controller
{
    /**
     * US-01: a borrower signs up and is logged in straight away
     * (the response already contains a token).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Only validated fields are used. The role is NOT taken from the
        // request: new accounts are always borrowers.
        $user = User::create($request->validated());

        return response()->json([
            'message' => __('messages.registered'),
            'data' => [
                'user' => new UserResource($user),
                'token' => $user->createToken('mobile-app')->plainTextToken,
            ],
        ], 201);
    }

    /**
     * US-02: borrower login (mobile app).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        return $this->loginAs($request, UserRole::Borrower, 'mobile-app');
    }

    /**
     * US-03: owner login (dashboard).
     */
    public function ownerLogin(LoginRequest $request): JsonResponse
    {
        return $this->loginAs($request, UserRole::Owner, 'dashboard');
    }

    /**
     * Shared login logic. Accounts are separated (team decision): the
     * owner can't log in to the app and a borrower can't log in to the
     * dashboard. In every failing case the answer is the same generic 401,
     * so nobody can find out which numbers are registered.
     */
    private function loginAs(LoginRequest $request, UserRole $role, string $tokenName): JsonResponse
    {
        $user = User::where('mobile', $request->input('mobile'))
            ->where('role', $role->value)
            ->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => __('messages.invalid_credentials')], 401);
        }

        // Sanctum tokens don't expire (config/sanctum.php 'expiration' => null),
        // so the user stays logged in until they log out (US-02).
        return response()->json([
            'message' => __('messages.logged_in'),
            'data' => [
                'user' => new UserResource($user),
                'token' => $user->createToken($tokenName)->plainTextToken,
            ],
        ]);
    }

    /**
     * US-02 / US-03: logout. Deletes only the token used for this request,
     * so after logout that token can't open any page (401).
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        // Stop push reminders to this phone after logout.
        if ($user->isBorrower()) {
            $user->update(['fcm_token' => null]);
        }

        return response()->json(['message' => __('messages.logged_out')]);
    }

    /**
     * The logged-in user (lets the app check that the saved token still works).
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * US-14: the app saves the phone's Firebase token after login.
     */
    public function updateDeviceToken(DeviceTokenRequest $request): JsonResponse
    {
        $request->user()->update(['fcm_token' => $request->input('fcm_token')]);

        return response()->json(['message' => __('messages.device_token_saved')]);
    }
}
