<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $certifications = collect($this->input('certifications', []))
            ->map(fn ($certification): string => trim(strip_tags((string) $certification)))
            ->filter()
            ->values()
            ->toArray();

        $languages = collect($this->input('languages', []))
            ->map(fn ($language): string => trim(strip_tags((string) $language)))
            ->filter()
            ->values()
            ->toArray();

        $this->merge([
            'education' => trim(strip_tags((string) $this->input('education', ''))),
            'certifications' => $certifications,
            'languages' => $languages,
        ]);
    }

    public function rules(): array
    {
        return [
            'education' => ['nullable', 'string', 'max:500'],
            'certifications' => ['required', 'array', 'min:1', 'max:10'],
            'certifications.*' => ['required', 'string', 'max:200'],
            'languages' => ['required', 'array', 'min:1', 'max:10'],
            'languages.*' => ['required', 'string', 'max:50'],
            'professional_credential_document' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'certifications.required' => 'Tambahkan minimal satu sertifikasi atau kredensial profesional.',
            'certifications.min' => 'Tambahkan minimal satu sertifikasi atau kredensial profesional.',
            'languages.required' => 'Tambahkan minimal satu bahasa yang Anda kuasai.',
            'languages.min' => 'Tambahkan minimal satu bahasa yang Anda kuasai.',
            'professional_credential_document.required' => 'Professional credential document wajib diupload.',
            'professional_credential_document.mimes' => 'Professional credential document harus berupa PDF.',
            'professional_credential_document.max' => 'Ukuran PDF maksimal 5 MB.',
        ];
    }
}
