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
        ];
    }
}
