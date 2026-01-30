<?php

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvailabilityRequest extends FormRequest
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
            'availability' => ['required', 'array', 'min:1'],
            'availability.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'availability.*.start_time' => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i'],
            'availability.*.end_time' => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i', 'after:availability.*.start_time'],
            'availability.*.is_available' => ['required', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'availability.required' => 'Atur jadwal ketersediaan Anda.',
            'availability.min' => 'Pilih minimal 1 hari kerja.',
            'availability.*.end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Filter only days that are marked as available
        if ($this->has('availability')) {
            $filtered = collect($this->availability)
                ->filter(fn($slot) => isset($slot['is_available']) && $slot['is_available'])
                ->values()
                ->toArray();
            
            // Ensure at least one day is selected
            if (empty($filtered)) {
                return;
            }
        }
    }
}
