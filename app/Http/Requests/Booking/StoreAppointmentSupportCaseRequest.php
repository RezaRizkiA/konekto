<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Support\AppointmentWorkflowStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreAppointmentSupportCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        if (! $appointment instanceof Appointment) {
            return false;
        }

        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if (! $user->can('view', $appointment)) {
            return false;
        }

        if ($appointment->user_id !== $user->id) {
            return false;
        }

        $appointment->loadMissing('transaction');

        return $appointment->transaction?->payment_status === PaymentStatus::Paid;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', 'in:expert_no_response,expert_rejected,reschedule_request,refund_request,manual_support'],
            'category' => ['required_without:type', 'required_if:type,manual_support', 'nullable', 'string', 'in:expert_response,meeting_access,payment,technical_issue,refund,reschedule,other'],
            'description' => ['required_without:type', 'required_if:type,manual_support', 'nullable', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Appointment|null $appointment */
            $appointment = $this->route('appointment');

            if ($appointment instanceof Appointment && $this->hasActiveSupportCase($appointment)) {
                $validator->errors()->add('appointment', 'Support case aktif sedang ditinjau.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'Tipe support case tidak valid.',
            'category.required_without' => 'Kategori wajib diisi.',
            'category.required_if' => 'Kategori wajib diisi untuk support manual.',
            'category.in' => 'Kategori support case tidak valid.',
            'description.required_without' => 'Deskripsi wajib diisi.',
            'description.required_if' => 'Deskripsi wajib diisi untuk support manual.',
            'description.min' => 'Deskripsi minimal 10 karakter.',
            'description.max' => 'Deskripsi maksimal 1000 karakter.',
        ];
    }

    private function hasActiveSupportCase(Appointment $appointment): bool
    {
        return $appointment->supportCases()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }
}
