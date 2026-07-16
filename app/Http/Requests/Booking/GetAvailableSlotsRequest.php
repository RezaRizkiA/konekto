<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

final class GetAvailableSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'consultation_package_id' => ['required', 'integer', 'exists:consultation_packages,id'],
            'skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'days' => ['nullable', 'integer', 'min:7', 'max:30'],
        ];
    }
}
