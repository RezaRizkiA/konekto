<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateAvailabilityRequest extends FormRequest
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
     *
     * @return array<string, array<int, string>>
     */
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

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'availability.required' => 'Atur jadwal ketersediaan Anda.',
            'availability.size'     => 'Jadwal harus mencakup 7 hari dalam seminggu.',
            'availability.*.end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}
