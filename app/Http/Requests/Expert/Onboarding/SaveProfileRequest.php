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

    public function rules(): array
    {
        return [
            'profession'          => ['required', 'string', 'min:5', 'max:100'],
            'linkedin_url'        => [
                'required',
                'string',
                'max:255',
                'url',
                'starts_with:http://,https://',
                'regex:/^https?:\/\/(www\.)?([a-z]{2,3}\.)?linkedin\.com\//i',
            ],
            'portfolio_url'       => [
                'nullable',
                'string',
                'max:255',
                'url',
                'starts_with:http://,https://',
            ],
            'years_of_experience' => ['required', 'integer', 'min:1', 'max:50'],
            'bio'                 => ['required', 'string', 'min:50', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $portfolioUrl = $this->input('portfolio_url');
        $linkedinUrl  = $this->input('linkedin_url');

        $this->merge([
            'profession'    => trim(strip_tags((string) $this->input('profession', ''))),
            'bio'           => trim(strip_tags((string) $this->input('bio', ''))),
            'linkedin_url'  => is_string($linkedinUrl) ? trim($linkedinUrl) : null,
            'portfolio_url' => (is_string($portfolioUrl) && trim($portfolioUrl) !== '') ? trim($portfolioUrl) : null,
        ]);
    }

    public function messages(): array
    {
        return [
            'profession.required'          => 'Profession is required.',
            'profession.min'               => 'Profession must be at least 5 characters.',
            'profession.max'               => 'Profession may not exceed 100 characters.',
            'linkedin_url.required'        => 'LinkedIn profile URL is required.',
            'linkedin_url.url'             => 'Please enter a valid URL for your LinkedIn profile.',
            'linkedin_url.starts_with'     => 'LinkedIn URL must start with http:// or https://.',
            'linkedin_url.regex'           => 'Please enter a valid LinkedIn profile URL (e.g., https://linkedin.com/in/yourprofile).',
            'linkedin_url.max'             => 'LinkedIn URL must not exceed 255 characters.',
            'portfolio_url.url'            => 'Please enter a valid URL for your portfolio.',
            'portfolio_url.starts_with'    => 'Portfolio URL must start with http:// or https://.',
            'portfolio_url.max'            => 'Portfolio URL must not exceed 255 characters.',
            'years_of_experience.required' => 'Years of experience is required.',
            'years_of_experience.integer'  => 'Years of experience must be a whole number.',
            'years_of_experience.min'      => 'Years of experience must be at least 1 year.',
            'years_of_experience.max'      => 'Years of experience must not exceed 50 years.',
            'bio.required'                 => 'Professional bio is required.',
            'bio.min'                      => 'Professional bio must be at least 50 characters.',
            'bio.max'                      => 'Professional bio must not exceed 2000 characters.',
        ];
    }
}
