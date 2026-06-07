<?php

namespace App\Http\Requests\User;

use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BookAppointmentRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expert_slug' => ['required', 'string', 'exists:experts,slug'],
            'package_key' => ['required', 'string', 'in:basic,standard,premium'],
            'date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.now()->addDays(14)->format('Y-m-d')],
            'start_time' => ['required', 'date_format:H:i'],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->validateSlotAvailability($validator);
        });
    }

    /**
     * Validate that the requested slot is available.
     */
    private function validateSlotAvailability(Validator $validator): void
    {
        $expert = Expert::where('slug', $this->expert_slug)->first();

        if (! $expert) {
            return;
        }

        // Look up the consultation package from the database
        $package = ConsultationPackage::where('expert_id', $expert->id)
            ->where('key', $this->package_key)
            ->where('is_active', true)
            ->first();

        if ($package === null) {
            $validator->errors()->add('package_key', 'Paket konsultasi tidak valid.');

            return;
        }

        $durationMinutes = (int) ($expert->default_session_duration_minutes ?? 60);

        $date = Carbon::parse($this->date);
        $startTime = $this->start_time;
        $endTime = Carbon::parse($startTime)->addMinutes($durationMinutes)->format('H:i');

        // Check if expert has availability for this day
        $dayAvailability = $expert->availability()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_available', true)
            ->first();

        if (! $dayAvailability) {
            $validator->errors()->add('date', 'Expert tidak tersedia pada hari ini.');

            return;
        }

        // Check if time is within availability window
        $availStart = Carbon::parse($dayAvailability->start_time)->format('H:i');
        $availEnd = Carbon::parse($dayAvailability->end_time)->format('H:i');

        if ($startTime < $availStart || $endTime > $availEnd) {
            $validator->errors()->add('start_time', 'Waktu yang dipilih di luar jam kerja expert.');

            return;
        }

        // Check for conflicting appointments
        $conflict = Appointment::where('expert_id', $expert->id)
            ->where('appointment_date', $date->format('Y-m-d'))
            ->whereIn('status', ['confirmed', 'pending_expert', 'pending_internal_approval'])
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where(function ($q) use ($startTime, $endTime) {
                    // Overlapping check
                    $q->whereRaw('start_time::time < ?::time', [$endTime])
                        ->whereRaw('end_time::time > ?::time', [$startTime]);
                });
            })
            ->exists();

        if ($conflict) {
            $validator->errors()->add('start_time', 'Slot waktu ini sudah dipesan. Silakan pilih waktu lain.');
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'date.before_or_equal' => 'Booking hanya tersedia untuk 14 hari ke depan.',
            'description.required' => 'Ceritakan masalah yang ingin Anda konsultasikan.',
            'description.min' => 'Deskripsi minimal 20 karakter.',
        ];
    }
}
