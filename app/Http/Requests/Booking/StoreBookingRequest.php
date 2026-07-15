<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

final class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'consultation_package_id' => ['required', 'integer', 'exists:consultation_packages,id'],
            'skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(30)->format('Y-m-d')],
            'start_time' => ['required', 'date_format:H:i'],
            'description' => ['required', 'string', 'max:2000'],
            'pre_consultation_answers' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Tanggal booking tidak boleh di masa lalu.',
            'date.before_or_equal' => 'Booking hanya tersedia untuk 30 hari ke depan.',
            'start_time.date_format' => 'Format waktu booking tidak valid.',
            'description.max' => 'Catatan booking maksimal 2000 karakter.',
        ];
    }
}
