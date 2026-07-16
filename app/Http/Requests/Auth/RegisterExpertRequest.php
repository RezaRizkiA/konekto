<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\SkillsWithinSingleCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterExpertRequest extends FormRequest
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
        $isStep1 = $this->routeIs('register.expert');
        if ($isStep1) {
            return [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
                'password' => ['required', Password::defaults()],
                // Honeypot - must be empty (bots fill this)
                'website' => ['nullable', 'max:0'],
            ];
        }

        return [
            'profession' => ['required', 'string', 'min:5', 'max:100'],
            'linkedin_url' => ['required', 'url', 'regex:/linkedin\.com/i'],
            'portfolio_url' => ['nullable', 'url'],
            'bio' => ['required', 'string', 'min:50', 'max:2000'],
            'years_of_experience' => ['required', 'integer', 'min:1', 'max:50'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'skill_ids' => ['required', 'array', 'min:1', 'max:10', new SkillsWithinSingleCategory()],
            'skill_ids.*' => ['exists:skills,id'],

            // Terms & Conditions
            'terms' => ['required', 'accepted'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => strip_tags($this->name),
            'email' => strtolower(trim($this->email)),
            'bio' => strip_tags($this->bio),
            'profession' => strip_tags($this->profession),
            'detailed_experience' => strip_tags($this->detailed_experience),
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
            'linkedin_url.regex' => 'Harus berupa link profil LinkedIn yang valid.',
            'bio.required' => 'Bio profil wajib diisi.',
            'bio.min' => 'Bio profil terlalu singkat (minimal 50 karakter).',
            'skill_ids.required' => 'Pilih minimal 1 keahlian.',
            'skill_ids.min' => 'Pilih minimal 1 keahlian.',
            'terms.required' => 'Anda harus menyetujui syarat dan ketentuan.',
            'terms.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
            'website.max' => 'Terjadi kesalahan. Silakan coba lagi.',
            'cv_file.file' => 'File CV harus berupa file yang valid.',
            'cv_file.mimes' => 'File CV harus berupa PDF.',
            'cv_file.max' => 'Ukuran file CV maksimal 5MB.',
        ];
    }
}
