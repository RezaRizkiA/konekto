<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Shared validation for account creation (user and expert registration).
 *
 * Both flows create the same underlying user account, so the account fields,
 * input normalization, honeypot protection and their messages are kept in one
 * place (DRY). Flows that need extra fields just extend this base and add them.
 */
abstract class AbstractRegistrationRequest extends FormRequest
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
                'email' => $this->messages()['honeypot.detected'],
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The name field is required.',
            'name.max' => 'The name must not be greater than 255 characters.',
            'email.required' => 'The email field is required.',
            'email.email' => 'The email must be a valid email address.',
            'email.unique' => 'The email has already been taken.',
            'password.required' => 'The password field is required.',
            'website.max' => 'An error occurred. Please try again.',
            'honeypot.detected' => 'An error occurred. Please try again.',
        ];
    }
}