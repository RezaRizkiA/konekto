<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use App\Rules\SkillsWithinSingleCategory;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateExpertSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('expert') === true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'skill_ids' => ['required', 'array', 'min:1', 'max:10', new SkillsWithinSingleCategory()],
            'skill_ids.*' => ['integer', 'exists:skills,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skill_ids.required' => 'Pilih minimal 1 keahlian.',
            'skill_ids.min' => 'Pilih minimal 1 keahlian.',
            'skill_ids.max' => 'Maksimal 10 keahlian.',
        ];
    }
}
