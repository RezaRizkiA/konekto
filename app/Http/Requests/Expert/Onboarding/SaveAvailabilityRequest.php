<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

final class SaveAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'availability'                   => ['required', 'array', 'size:7'],
            'availability.*.day_of_week'     => ['required', 'integer', 'between:0,6'],
            'availability.*.is_available'    => ['required', 'boolean'],
            'availability.*.start_time'      => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i'],
            'availability.*.end_time'        => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i', 'after:availability.*.start_time'],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator): void {
            $availability = $this->input('availability');

            if (is_array($availability) && ! collect($availability)->contains('is_available', true)) {
                $validator->errors()->add(
                    'availability',
                    'Set at least one available day before continuing.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'availability.*.end_time.after' => 'End time must be after start time.',
        ];
    }
}
