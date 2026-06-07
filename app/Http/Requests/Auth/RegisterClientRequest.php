<?php

namespace App\Http\Requests\Auth;

use App\Enums\ClientType;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterClientRequest extends FormRequest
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
            // User fields
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],

            // Client/Company fields
            'company_name' => ['required', 'string', 'max:255'],
            'company_type' => ['required', Rule::enum(ClientType::class)],
            'company_website' => ['nullable', 'url', 'max:255'],
            'company_about' => ['nullable', 'string', 'max:1000'],

            // Skills needed (optional)
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['exists:skills,id'],

            // Terms & Conditions
            'terms' => ['required', 'accepted'],

            // Honeypot - must be empty (bots fill this)
            'website' => ['nullable', 'max:0'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim($this->email)),
            'name' => strip_tags($this->name),
            'company_name' => strip_tags($this->company_name),
            'company_about' => strip_tags($this->company_about),
        ]);
    }

    /**
     * Handle a passed validation attempt.
     * Check honeypot field - if filled, silently reject (likely a bot)
     */
    protected function passedValidation(): void
    {
        // If honeypot is filled, it's a bot - throw validation exception
        if (! empty($this->website)) {
            throw ValidationException::withMessages([
                'email' => 'Terjadi kesalahan. Silakan coba lagi.',
            ]);
        }
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'company_type.required' => 'Tipe perusahaan wajib dipilih.',
            'terms.required' => 'Anda harus menyetujui syarat dan ketentuan.',
            'terms.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
            'website.max' => 'Terjadi kesalahan. Silakan coba lagi.',
        ];
    }
}
