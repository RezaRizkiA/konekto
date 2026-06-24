<?php

declare(strict_types=1);

namespace App\Http\Requests\Expert;

use Illuminate\Foundation\Http\FormRequest;

final class ProposeAppointmentRescheduleRequest extends FormRequest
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
            'requested_appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i', 'after:requested_start_time'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
