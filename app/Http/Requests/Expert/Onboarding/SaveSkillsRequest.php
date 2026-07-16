<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use App\Rules\SkillsWithinSingleCategory;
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
            'skill_ids'   => ['required', 'array', 'min:1', 'max:10', new SkillsWithinSingleCategory()],
            'skill_ids.*' => ['exists:skills,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'skill_ids.required' => 'Pilih minimal satu keahlian.',
            'skill_ids.min'      => 'Pilih minimal satu keahlian.',
            'skill_ids.max'      => 'Maksimal 10 keahlian yang dapat dipilih.',
            'skill_ids.*.exists' => 'Salah satu keahlian yang dipilih tidak valid.',
        ];
    }
}
