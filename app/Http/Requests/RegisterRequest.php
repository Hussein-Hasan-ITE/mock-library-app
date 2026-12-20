<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * US-01: borrower sign-up. Runs before AuthController@register; if a rule
 * fails, Laravel answers 422 with the errors and the controller never runs.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone may sign up
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // 10 digits starting with 09, and not used by another account.
            'mobile' => ['required', 'string', 'regex:/^09\d{8}$/', 'unique:users,mobile'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => __('messages.mobile_format'),
            'mobile.unique' => __('messages.mobile_taken'),
        ];
    }
}
