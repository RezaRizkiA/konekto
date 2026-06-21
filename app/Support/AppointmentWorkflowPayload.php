<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use Illuminate\Support\Carbon;

final class AppointmentWorkflowPayload
{
    public const MAX_RESCHEDULE_REQUESTS_PER_ROLE = 2;

    /**
     * @return array<string, mixed>
     */
    public static function supportCase(AppointmentSupportCase $supportCase): array
    {
        return [
            'id' => $supportCase->id,
            'appointmentId' => $supportCase->appointment_id,
            'type' => $supportCase->type,
            'category' => $supportCase->category,
            'categoryLabel' => AppointmentWorkflowStatus::supportCategoryLabel($supportCase->category),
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
            'waitingOn' => $refundRequest->waiting_on,
            'waitingOnLabel' => AppointmentWorkflowStatus::waitingOnLabel($refundRequest->waiting_on),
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
            'statusLabel' => AppointmentWorkflowStatus::label($rescheduleRequest->status),
            'requestedByRole' => $rescheduleRequest->requested_by_role,
            'waitingOn' => $rescheduleRequest->waiting_on,
            'waitingOnLabel' => AppointmentWorkflowStatus::waitingOnLabel($rescheduleRequest->waiting_on),
            'expiresAt' => $rescheduleRequest->expires_at?->toISOString(),
            'expiredAt' => $rescheduleRequest->expired_at?->toISOString(),
            'decidedAt' => $rescheduleRequest->decided_at?->toISOString(),
            'decisionNote' => $rescheduleRequest->decision_note,
            'systemReason' => $rescheduleRequest->system_reason,
            'createdAt' => $rescheduleRequest->created_at?->toISOString(),
            'createdAtLabel' => $rescheduleRequest->created_at?->diffForHumans(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function reschedulePolicy(Appointment $appointment, string $role = 'user'): array
    {
        $used = self::reschedulesUsed($appointment, $role);
        $remaining = max(0, self::MAX_RESCHEDULE_REQUESTS_PER_ROLE - $used);
        $startsAt = Carbon::parse(
            $appointment->appointment_date?->toDateString().' '.$appointment->start_time,
            config('app.timezone'),
        );
        $deadline = $startsAt->copy()->subDay();
        $activeRequest = $appointment->rescheduleRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->latest()
            ->first();
        $disabledReason = self::rescheduleDisabledReason($appointment, $role, $remaining, $activeRequest !== null, $deadline);

        return [
            'used' => $used,
            'limit' => self::MAX_RESCHEDULE_REQUESTS_PER_ROLE,
            'remaining' => $remaining,
            'deadlineAt' => $deadline->toISOString(),
            'deadlineLabel' => $deadline->translatedFormat('d F Y, H:i').' WIB',
            'statusLabel' => $disabledReason === null ? 'Tersedia' : self::policyStatusLabel($disabledReason),
            'disabledReason' => $disabledReason,
        ];
    }

    public static function reschedulesUsed(Appointment $appointment, string $role): int
    {
        $query = $appointment->rescheduleRequests()
            ->where('requested_by_role', $role);

        if ($role === 'user') {
            return $query->count();
        }

        return $query
            ->where('status', 'approved')
            ->count();
    }

    private static function rescheduleDisabledReason(
        Appointment $appointment,
        string $role,
        int $remaining,
        bool $hasActiveRequest,
        Carbon $deadline,
    ): ?string {
        if ($hasActiveRequest) {
            return 'Request reschedule aktif sedang diproses.';
        }

        if ($remaining <= 0) {
            return $role === 'user'
                ? 'Kuota reschedule user sudah habis.'
                : 'Kuota reschedule expert sudah habis.';
        }

        if ($appointment->status?->isFinal()) {
            return 'Booking final tidak bisa di-reschedule.';
        }

        if (! $deadline->isFuture()) {
            return $role === 'user'
                ? 'Reschedule user hanya tersedia maksimal H-24 sebelum sesi.'
                : 'Proposal reschedule expert hanya tersedia maksimal H-24 sebelum sesi. Gunakan chat untuk koordinasi jadwal.';
        }

        return null;
    }

    private static function policyStatusLabel(string $disabledReason): string
    {
        if (str_contains($disabledReason, 'Kuota')) {
            return 'Limit';
        }

        if (str_contains($disabledReason, 'H-24')) {
            return 'H-24';
        }

        if (str_contains($disabledReason, 'aktif')) {
            return 'Pending';
        }

        return 'Tidak tersedia';
    }
}
