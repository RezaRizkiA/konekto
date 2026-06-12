<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;

final class AppointmentActionAvailability
{
    public const CONTACT_SUPPORT = 'contact_support';

    public const REQUEST_RESCHEDULE = 'request_reschedule';

    public const REQUEST_REFUND = 'request_refund';

    public static function requiresSupportReview(
        Appointment $appointment,
        AppointmentSessionWindow $sessionWindow,
    ): bool {
        return self::isPaid($appointment)
            && $appointment->status === AppointmentStatus::PendingExpert
            && $sessionWindow->expertResponseState($appointment->status) === 'overdue';
    }

    /**
     * @return list<array{key:string,available:bool,disabledReason:?string,policyHint:?string}>
     */
    public static function availableActions(Appointment $appointment, ?User $viewer = null): array
    {
        if (! self::isPaid($appointment) || ! self::viewerOwnsAppointment($appointment, $viewer)) {
            return [
                self::action(self::CONTACT_SUPPORT, false, 'Action tersedia setelah pembayaran berhasil.', 'Support dapat dihubungi untuk booking paid.'),
                self::action(self::REQUEST_RESCHEDULE, false, 'Reschedule tersedia setelah pembayaran berhasil.', 'Reschedule hanya bisa diajukan sebelum booking final.'),
                self::action(self::REQUEST_REFUND, false, 'Refund tersedia untuk kasus tertentu setelah pembayaran berhasil.', 'Refund ditinjau oleh tim support.'),
            ];
        }

        $hasActiveSupportCase = self::hasActiveSupportCase($appointment);
        $hasActiveRescheduleRequest = self::hasActiveRescheduleRequest($appointment);
        $hasActiveRefundRequest = self::hasActiveRefundRequest($appointment);

        return [
            self::action(
                self::CONTACT_SUPPORT,
                ! $hasActiveSupportCase,
                $hasActiveSupportCase ? 'Support case aktif sedang ditinjau.' : null,
                'Gunakan support untuk kendala booking, pembayaran, akses meeting, atau eskalasi.',
            ),
            self::action(
                self::REQUEST_RESCHEDULE,
                ! $appointment->status?->isFinal() && ! $hasActiveRescheduleRequest && self::isBeforeUserRescheduleCutoff($appointment),
                self::rescheduleDisabledReason($appointment, $hasActiveRescheduleRequest),
                'Reschedule akan ditinjau sebelum jadwal booking berubah.',
            ),
            self::action(
                self::REQUEST_REFUND,
                self::canRequestRefund($appointment) && ! $hasActiveRefundRequest,
                self::refundDisabledReason($appointment, $hasActiveRefundRequest),
                'Refund request ditinjau oleh tim support sebelum proses payment gateway.',
            ),
        ];
    }

    public static function actionIsAvailable(array $availableActions, string $action): bool
    {
        foreach ($availableActions as $availableAction) {
            if (($availableAction['key'] ?? null) === $action) {
                return (bool) ($availableAction['available'] ?? false);
            }
        }

        return false;
    }

    /**
     * @return array{key:string,available:bool,disabledReason:?string,policyHint:?string}
     */
    private static function action(string $key, bool $available, ?string $disabledReason, ?string $policyHint): array
    {
        return [
            'key' => $key,
            'available' => $available,
            'disabledReason' => $available ? null : $disabledReason,
            'policyHint' => $policyHint,
        ];
    }

    private static function isPaid(Appointment $appointment): bool
    {
        return $appointment->transaction?->payment_status === PaymentStatus::Paid;
    }

    private static function viewerOwnsAppointment(Appointment $appointment, ?User $viewer): bool
    {
        return $viewer !== null && $appointment->user_id === $viewer->id;
    }

    private static function canRequestRefund(Appointment $appointment): bool
    {
        return in_array($appointment->status, [
            AppointmentStatus::PendingExpert,
            AppointmentStatus::Rejected,
            AppointmentStatus::Cancelled,
            AppointmentStatus::Expired,
        ], true) || $appointment->support_escalated_at !== null;
    }

    private static function hasActiveSupportCase(Appointment $appointment): bool
    {
        return $appointment->supportCases()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private static function hasActiveRescheduleRequest(Appointment $appointment): bool
    {
        return $appointment->rescheduleRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private static function hasActiveRefundRequest(Appointment $appointment): bool
    {
        return $appointment->refundRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private static function rescheduleDisabledReason(Appointment $appointment, bool $hasActiveRequest): ?string
    {
        if ($hasActiveRequest) {
            return 'Request reschedule aktif sedang diproses.';
        }

        if ($appointment->status?->isFinal()) {
            return 'Booking final tidak bisa di-reschedule.';
        }

        if (! self::isBeforeUserRescheduleCutoff($appointment)) {
            return 'Reschedule user hanya tersedia maksimal H-24 sebelum sesi.';
        }

        return null;
    }

    private static function refundDisabledReason(Appointment $appointment, bool $hasActiveRequest): ?string
    {
        if ($hasActiveRequest) {
            return 'Refund request aktif sedang diproses.';
        }

        if (! self::canRequestRefund($appointment)) {
            return 'Refund belum tersedia untuk status booking ini.';
        }

        return null;
    }

    private static function isBeforeUserRescheduleCutoff(Appointment $appointment): bool
    {
        return Carbon::parse(
            $appointment->appointment_date?->toDateString().' '.$appointment->start_time,
            config('app.timezone'),
        )->subDay()->isFuture();
    }
}
