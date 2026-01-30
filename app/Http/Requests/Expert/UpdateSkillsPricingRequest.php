<?php

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSkillsPricingRequest extends FormRequest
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
            'skill_ids' => ['required', 'array', 'min:1', 'max:10'],
            'skill_ids.*' => ['exists:skills,id'],
            'hourly_rate' => ['required', 'numeric', 'min:50000', 'max:10000000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'skill_ids.required' => 'Pilih minimal 1 keahlian.',
            'skill_ids.min' => 'Pilih minimal 1 keahlian.',
            'skill_ids.max' => 'Maksimal 10 keahlian.',
            'hourly_rate.required' => 'Tarif per jam wajib diisi.',
            'hourly_rate.min' => 'Tarif minimal Rp 50.000 per jam.',
            'hourly_rate.max' => 'Tarif maksimal Rp 10.000.000 per jam.',
        ];
    }
}
