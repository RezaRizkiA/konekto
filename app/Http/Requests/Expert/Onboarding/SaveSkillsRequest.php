<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

final class SaveSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skill_ids'   => ['required', 'array', 'min:1', 'max:10'],
            'skill_ids.*' => ['exists:skills,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'skill_ids.required' => 'Select at least 1 skill.',
            'skill_ids.min'      => 'Select at least 1 skill.',
            'skill_ids.max'      => 'Maximum 10 skills allowed.',
            'skill_ids.*.exists' => 'One or more selected skills are invalid.',
        ];
    }
}
