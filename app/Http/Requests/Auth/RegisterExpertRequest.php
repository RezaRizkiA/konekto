<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // User fields
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Password::defaults()],

            // Expert fields
            'phone' => ['nullable', 'string', 'max:20'],
            'bio' => ['required', 'string', 'max:1000'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:50'],
            'education' => ['nullable', 'string', 'max:500'],
            'skill_ids' => ['required', 'array', 'min:1'],
            'skill_ids.*' => ['exists:skills,id'],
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
            'bio' => strip_tags($this->bio),
            'education' => strip_tags($this->education),
        ]);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, dan underscore.',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah terdaftar.',
            'phone.required' => 'Nomor telepon wajib diisi untuk expert.',
            'bio.required' => 'Bio wajib diisi.',
            'hourly_rate.required' => 'Tarif per jam wajib diisi.',
            'skill_ids.required' => 'Pilih minimal 1 keahlian.',
            'skill_ids.min' => 'Pilih minimal 1 keahlian.',
        ];
    }
}
