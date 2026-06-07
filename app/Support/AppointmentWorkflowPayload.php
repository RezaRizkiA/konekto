<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;

final class AppointmentWorkflowPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function supportCase(AppointmentSupportCase $supportCase): array
    {
        return [
            'id' => $supportCase->id,
            'appointmentId' => $supportCase->appointment_id,
            'type' => $supportCase->type,
            'status' => $supportCase->status,
            'subject' => $supportCase->subject,
            'description' => $supportCase->description,
            'createdAt' => $supportCase->created_at?->toISOString(),
            'createdAtLabel' => $supportCase->created_at?->diffForHumans(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function refundRequest(AppointmentRefundRequest $refundRequest): array
    {
        return [
            'id' => $refundRequest->id,
            'appointmentId' => $refundRequest->appointment_id,
            'supportCaseId' => $refundRequest->support_case_id,
            'amount' => $refundRequest->amount === null ? null : (float) $refundRequest->amount,
            'reason' => $refundRequest->reason,
            'status' => $refundRequest->status,
            'createdAt' => $refundRequest->created_at?->toISOString(),
            'createdAtLabel' => $refundRequest->created_at?->diffForHumans(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function rescheduleRequest(AppointmentRescheduleRequest $rescheduleRequest): array
    {
        return [
            'id' => $rescheduleRequest->id,
            'appointmentId' => $rescheduleRequest->appointment_id,
            'supportCaseId' => $rescheduleRequest->support_case_id,
            'oldAppointmentDate' => $rescheduleRequest->old_appointment_date?->toDateString(),
            'oldStartTime' => $rescheduleRequest->old_start_time,
            'oldEndTime' => $rescheduleRequest->old_end_time,
            'requestedAppointmentDate' => $rescheduleRequest->requested_appointment_date?->toDateString(),
            'requestedStartTime' => $rescheduleRequest->requested_start_time,
            'requestedEndTime' => $rescheduleRequest->requested_end_time,
            'reason' => $rescheduleRequest->reason,
            'status' => $rescheduleRequest->status,
            'createdAt' => $rescheduleRequest->created_at?->toISOString(),
            'createdAtLabel' => $rescheduleRequest->created_at?->diffForHumans(),
        ];
    }
}
