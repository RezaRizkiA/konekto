<?php

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfessionalInfoRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'bio' => ['required', 'string', 'min:50', 'max:2000'],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:50'],
            'education' => ['nullable', 'string', 'max:500'],
            'certifications' => ['nullable', 'array'],
            'certifications.*' => ['string', 'max:200'],
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['string', 'max:50'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'bio.required' => 'Bio wajib diisi.',
            'bio.min' => 'Bio minimal 50 karakter untuk menggambarkan keahlian Anda.',
            'years_of_experience.required' => 'Tahun pengalaman wajib diisi.',
            'languages.required' => 'Pilih minimal 1 bahasa yang Anda kuasai.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('bio')) {
            $this->merge([
                'bio' => clean((string) $this->input('bio'), 'expert_bio'),
            ]);
        }
    }
}
