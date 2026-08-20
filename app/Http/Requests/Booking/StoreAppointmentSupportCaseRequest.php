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
                $validator->errors()->add('appointment', 'An active support case is currently under review.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'The selected support case type is invalid.',
            'category.required_without' => 'The category field is required.',
            'category.required_if' => 'The category field is required for manual support.',
            'category.in' => 'The selected support case category is invalid.',
            'description.required_without' => 'The description field is required.',
            'description.required_if' => 'The description field is required for manual support.',
            'description.min' => 'The description must be at least 10 characters.',
            'description.max' => 'The description may not be greater than 1000 characters.',
        ];
    }

    private function hasActiveSupportCase(Appointment $appointment): bool
    {
        return $appointment->supportCases()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }
}
