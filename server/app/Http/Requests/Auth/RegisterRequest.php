<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => [
                'required', 
                'confirmed', // Checks against a matching 'password_confirmation' field
                Password::min(8)->max(100)
            ],
            'phone' => 'nullable|numeric|digits:10',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:7989', // Max size 7.2MB
        ];
    }
}
