<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Password::defaults()],
            'redirect_to' => ['nullable', 'string', 'max:500'],

            // Honeypot - must be empty. Bots often fill this.
            'website' => ['nullable', 'max:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $name = $this->input('name');

        $this->merge([
            'email' => is_string($email) ? strtolower(trim($email)) : $email,
            'name' => is_string($name) ? trim(strip_tags($name)) : $name,
        ]);
    }

    protected function passedValidation(): void
    {
        if (! empty($this->input('website'))) {
            throw ValidationException::withMessages([
                'email' => 'An error occurred. Please try again.',
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email is already registered.',
            'website.max' => 'An error occurred. Please try again.',
        ];
    }
}
