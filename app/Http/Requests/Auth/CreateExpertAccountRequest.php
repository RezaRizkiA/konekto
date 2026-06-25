<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class CreateExpertAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => strip_tags(trim((string) $this->input('name', ''))),
            'email' => strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', Password::defaults()],
            'website'  => ['nullable', 'max:0'],
        ];
    }

    public function passedValidation(): void
    {
        if ((string) $this->input('website', '') !== '') {
            throw ValidationException::withMessages([
                'email' => 'Terjadi kesalahan. Silakan coba lagi.',
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'email.unique'  => 'Email sudah terdaftar.',
            'website.max'   => 'Terjadi kesalahan. Silakan coba lagi.',
        ];
    }
}
