<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

final class SaveProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'profession' => strip_tags((string) $this->input('profession', '')),
            'bio'        => strip_tags((string) $this->input('bio', '')),
            'education'  => $this->has('education')
                ? strip_tags((string) $this->input('education', ''))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'profession'          => ['required', 'string', 'min:5', 'max:100'],
            'linkedin_url'        => ['required', 'url', 'regex:/linkedin\.com/i'],
            'portfolio_url'       => ['nullable', 'url'],
            'years_of_experience' => ['required', 'integer', 'min:1', 'max:50'],
            'bio'                 => ['required', 'string', 'min:50', 'max:2000'],
            'education'           => ['nullable', 'string', 'max:1000'],
            'certifications'      => ['nullable', 'array', 'max:10'],
            'certifications.*'    => ['string', 'max:100'],
            'languages'           => ['nullable', 'array', 'max:5'],
            'languages.*'         => ['string', 'max:50'],
            'verification_doc'    => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'linkedin_url.required' => 'URL LinkedIn wajib diisi.',
            'linkedin_url.url'      => 'URL LinkedIn tidak valid.',
            'linkedin_url.regex'    => 'URL harus merupakan profil LinkedIn yang valid.',
            'bio.required'          => 'Bio wajib diisi.',
            'bio.min'               => 'Bio harus memiliki minimal 50 karakter.',
            'profession.min'        => 'Profesi harus memiliki minimal 5 karakter.',
            'certifications.max'    => 'Maksimal 10 sertifikasi yang dapat dimasukkan.',
            'languages.max'         => 'Maksimal 5 bahasa yang dapat dimasukkan.',
        ];
    }
}
