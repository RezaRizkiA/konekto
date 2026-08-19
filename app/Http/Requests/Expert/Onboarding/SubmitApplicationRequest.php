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

    public function rules(): array
    {
        return [
            'education' => ['nullable', 'array', 'max:10'],
            'education.*.institution' => ['required_with:education', 'string', 'max:200'],
            'education.*.degree' => ['required_with:education', 'string', 'max:200'],
            'education.*.start_year' => ['required_with:education', 'string', 'max:20'],
            'education.*.end_year' => ['required_with:education', 'string', 'max:20'],

            'certifications' => ['nullable', 'array', 'max:10'],
            'certifications.*' => ['required_with:certifications', 'string', 'max:200'],

            'work_experiences' => ['nullable', 'array', 'max:10'],
            'work_experiences.*.job_title' => ['required_with:work_experiences', 'string', 'max:200'],
            'work_experiences.*.company_name' => ['required_with:work_experiences', 'string', 'max:200'],
            'work_experiences.*.start_year' => ['required_with:work_experiences', 'string', 'max:20'],
            'work_experiences.*.end_year' => ['required_with:work_experiences', 'string', 'max:20'],
            'work_experiences.*.summary' => ['nullable', 'string', 'max:1000'],

            'languages' => ['nullable', 'array', 'max:10'],
            'languages.*' => ['required_with:languages', 'string', 'max:50'],

            'professional_credential_document' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'professional_credential_document.required' => 'Professional credential document is required.',
            'professional_credential_document.mimes' => 'Professional credential document must be a PDF.',
            'professional_credential_document.max' => 'PDF size must not exceed 5 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $education = collect($this->input('education', []))
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item): array => [
                'institution' => trim(strip_tags((string) ($item['institution'] ?? ''))),
                'degree' => trim(strip_tags((string) ($item['degree'] ?? ''))),
                'start_year' => trim(strip_tags((string) ($item['start_year'] ?? ''))),
                'end_year' => trim(strip_tags((string) ($item['end_year'] ?? ''))),
            ])
            ->filter(fn (array $item) => $item['institution'] !== '' || $item['degree'] !== '')
            ->values()
            ->toArray();

        $certifications = collect($this->input('certifications', []))
            ->map(function ($item): ?string {
                if (is_array($item)) {
                    $str = trim(strip_tags((string) ($item['title'] ?? '')));
                    return $str !== '' ? $str : null;
                }

                $str = trim(strip_tags((string) $item));
                return $str !== '' ? $str : null;
            })
            ->filter()
            ->values()
            ->toArray();

        $workExperiences = collect($this->input('work_experiences', []))
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item): array => [
                'job_title' => trim(strip_tags((string) ($item['job_title'] ?? ''))),
                'company_name' => trim(strip_tags((string) ($item['company_name'] ?? ''))),
                'start_year' => trim(strip_tags((string) ($item['start_year'] ?? ''))),
                'end_year' => trim(strip_tags((string) ($item['end_year'] ?? ''))),
                'summary' => trim(strip_tags((string) ($item['summary'] ?? ''))),
            ])
            ->filter(fn (array $item) => $item['job_title'] !== '' || $item['company_name'] !== '')
            ->values()
            ->toArray();

        $languages = collect($this->input('languages', []))
            ->map(fn ($language): string => trim(strip_tags((string) $language)))
            ->filter()
            ->values()
            ->toArray();

        $this->merge([
            'education' => $education,
            'certifications' => $certifications,
            'work_experiences' => $workExperiences,
            'languages' => $languages,
        ]);
    }
}
