<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateExpertProfessionalProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('expert') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $expertId = $this->user()?->expert?->id;

        return [
            'slug' => [
                'required',
                'string',
                'min:3',
                'max:60',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('experts', 'slug')->ignore($expertId),
            ],
            'profession' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'years_of_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:1000'],
            'certifications' => ['nullable', 'array'],
            'certifications.*' => ['string', 'max:255'],
            'languages' => ['nullable', 'array'],
            'languages.*' => ['string', 'max:100'],

        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'URL profil publik (slug) wajib diisi.',
            'slug.min' => 'Slug minimal harus 3 karakter.',
            'slug.max' => 'Slug maksimal 60 karakter.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug sudah digunakan oleh expert lain.',
            'linkedin_url.url' => 'URL LinkedIn tidak valid.',
            'portfolio_url.url' => 'URL Portfolio tidak valid.',
            'years_of_experience.min' => 'Pengalaman kerja tidak boleh kurang dari 0 tahun.',
            'years_of_experience.max' => 'Pengalaman kerja tidak boleh lebih dari 60 tahun.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('bio')) {
            $this->merge([
                'bio' => clean((string) $this->input('bio'), 'expert_bio'),
            ]);
        }

        if ($this->has('profession')) {
            $this->merge([
                'profession' => trim(strip_tags((string) $this->input('profession', ''))),
            ]);
        }
    }
}
