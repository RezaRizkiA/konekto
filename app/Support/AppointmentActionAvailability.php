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
    private const MAX_APPROVED_RESCHEDULES_PER_ROLE = 2;

    public const CONTACT_SUPPORT = 'contact_support';

    public const REQUEST_RESCHEDULE = 'request_reschedule';

    public const REQUEST_REFUND = 'request_refund';

    public const APPROVE_BOOKING = 'approve_booking';

    public const REJECT_BOOKING = 'reject_booking';

    public const MANAGE_MEETING_LINK = 'manage_meeting_link';

    public const COMPLETE_SESSION = 'complete_session';

    public const PROPOSE_RESCHEDULE = 'propose_reschedule';

    public const DECIDE_RESCHEDULE = 'decide_reschedule';

    public const ADMIN_REVIEW_WORKFLOW = 'admin_review_workflow';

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
        if ($viewer === null) {
            return self::emptyActions();
        }

        if ($viewer->hasRole('admin')) {
            return self::adminActions($appointment);
        }

        if (self::viewerIsAppointmentExpert($appointment, $viewer)) {
            return self::expertActions($appointment, $viewer);
        }

        if (self::viewerOwnsAppointment($appointment, $viewer)) {
            return self::userActions($appointment);
        }

        return self::emptyActions();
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
     * @return list<array{key:string,available:bool,disabledReason:?string,policyHint:?string}>
     */
    private static function userActions(Appointment $appointment): array
    {
        if (! self::isPaid($appointment)) {
            return [
                self::action(self::CONTACT_SUPPORT, false, 'Action tersedia setelah pembayaran berhasil.', 'Support dapat dihubungi untuk booking paid.'),
                self::action(self::REQUEST_RESCHEDULE, false, 'Reschedule tersedia setelah pembayaran berhasil.', 'Reschedule hanya bisa diajukan sebelum booking final.'),
                self::action(self::REQUEST_REFUND, false, 'Refund tersedia untuk kasus tertentu setelah pembayaran berhasil.', 'Refund ditinjau oleh tim support.'),
                self::action(self::DECIDE_RESCHEDULE, false, null, 'User dapat menyetujui atau menolak proposal reschedule dari expert.'),
            ];
        }

        $hasActiveSupportCase = self::hasActiveSupportCase($appointment);
        $hasActiveRescheduleRequest = self::hasActiveRescheduleRequest($appointment);
        $hasActiveRefundRequest = self::hasActiveRefundRequest($appointment);
        $activeRescheduleWaitingOn = self::activeRescheduleWaitingOn($appointment);
        $userReschedulesRemaining = self::approvedReschedulesRemaining($appointment, 'user');

        return [
            self::action(
                self::CONTACT_SUPPORT,
                ! $hasActiveSupportCase,
                $hasActiveSupportCase ? 'Support case aktif sedang ditinjau.' : null,
                'Gunakan support untuk kendala booking, pembayaran, akses meeting, atau eskalasi.',
            ),
            self::action(
                self::REQUEST_RESCHEDULE,
                ! $appointment->status?->isFinal() && ! $hasActiveRescheduleRequest && self::isBeforeUserRescheduleCutoff($appointment) && $userReschedulesRemaining > 0,
                self::rescheduleDisabledReason($appointment, $hasActiveRescheduleRequest, $userReschedulesRemaining),
                'Reschedule menunggu persetujuan expert sebelum jadwal booking berubah.',
            ),
            self::action(
                self::REQUEST_REFUND,
                self::canRequestRefund($appointment) && ! $hasActiveRefundRequest,
                self::refundDisabledReason($appointment, $hasActiveRefundRequest),
                'Refund request ditinjau oleh tim support sebelum proses payment gateway.',
            ),
            self::action(
                self::DECIDE_RESCHEDULE,
                $activeRescheduleWaitingOn === 'user',
                $activeRescheduleWaitingOn === null ? null : 'Menunggu keputusan pihak lain.',
                'User dapat menyetujui atau menolak proposal reschedule dari expert.',
            ),
        ];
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

    /**
     * @return list<array{key:string,available:bool,disabledReason:?string,policyHint:?string}>
     */
    private static function expertActions(Appointment $appointment, User $viewer): array
    {
        $sessionWindow = AppointmentSessionWindow::for($appointment);
        $activeRescheduleWaitingOn = self::activeRescheduleWaitingOn($appointment);
        $hasActiveRescheduleRequest = self::hasActiveRescheduleRequest($appointment);
        $expertReschedulesRemaining = self::approvedReschedulesRemaining($appointment, 'expert');
        $canApprovePendingBooking = $appointment->status === AppointmentStatus::PendingExpert
            && $sessionWindow->startsAt->isFuture();
        $isConfirmedOrInProgress = in_array($appointment->status, [
            AppointmentStatus::Confirmed,
            AppointmentStatus::InProgress,
        ], true);

        return [
            self::action(
                self::APPROVE_BOOKING,
                $canApprovePendingBooking,
                self::approveBookingDisabledReason($appointment, $sessionWindow),
                'Expert dapat mengonfirmasi booking pending.',
            ),
            self::action(
                self::REJECT_BOOKING,
                $appointment->status === AppointmentStatus::PendingExpert,
                'Booking tidak sedang menunggu konfirmasi expert.',
                'Expert dapat menolak booking pending dengan alasan.',
            ),
            self::action(
                self::MANAGE_MEETING_LINK,
                $isConfirmedOrInProgress,
                'Link meeting hanya bisa diatur untuk booking terkonfirmasi atau berlangsung.',
                'Expert mengatur link meeting untuk sesi aktif.',
            ),
            self::action(
                self::COMPLETE_SESSION,
                $isConfirmedOrInProgress && self::isPaid($appointment) && $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt),
                'Sesi bisa diselesaikan setelah mulai dan payment paid.',
                'Expert menyelesaikan sesi setelah konsultasi dimulai.',
            ),
            self::action(
                self::PROPOSE_RESCHEDULE,
                ! $appointment->status?->isFinal() && ! $hasActiveRescheduleRequest && self::isBeforeExpertRescheduleCutoff($appointment) && $expertReschedulesRemaining > 0,
                self::expertRescheduleDisabledReason($appointment, $hasActiveRescheduleRequest, $expertReschedulesRemaining),
                'Expert dapat mengirim proposal reschedule ke user.',
            ),
            self::action(
                self::DECIDE_RESCHEDULE,
                $activeRescheduleWaitingOn === 'expert',
                $activeRescheduleWaitingOn === null ? null : 'Menunggu keputusan pihak lain.',
                'Expert dapat menyetujui atau menolak request reschedule user.',
            ),
        ];
    }

    /**
     * @return list<array{key:string,available:bool,disabledReason:?string,policyHint:?string}>
     */
    private static function adminActions(Appointment $appointment): array
    {
        $hasWorkflow = self::hasActiveSupportCase($appointment)
            || self::hasActiveRescheduleRequest($appointment)
            || self::hasActiveRefundRequest($appointment);

        return [
            self::action(
                self::ADMIN_REVIEW_WORKFLOW,
                $hasWorkflow,
                'Tidak ada workflow aktif yang perlu direview.',
                'Admin menindaklanjuti support, refund, atau reschedule melalui Support Queue.',
            ),
        ];
    }

    /**
     * @return list<array{key:string,available:bool,disabledReason:?string,policyHint:?string}>
     */
    private static function emptyActions(): array
    {
        return [
            self::action(self::CONTACT_SUPPORT, false, null, null),
            self::action(self::REQUEST_RESCHEDULE, false, null, null),
            self::action(self::REQUEST_REFUND, false, null, null),
        ];
    }

    private static function viewerOwnsAppointment(Appointment $appointment, ?User $viewer): bool
    {
        return $viewer !== null && $appointment->user_id === $viewer->id;
    }

    private static function viewerIsAppointmentExpert(Appointment $appointment, User $viewer): bool
    {
        return $viewer->hasRole('expert') && $appointment->expert?->user_id === $viewer->id;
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

    private static function rescheduleDisabledReason(Appointment $appointment, bool $hasActiveRequest, int $remaining): ?string
    {
        if ($hasActiveRequest) {
            return 'Request reschedule aktif sedang diproses.';
        }

        if ($remaining <= 0) {
            return 'Kuota reschedule user sudah habis.';
        }

        if ($appointment->status?->isFinal()) {
            return 'Booking final tidak bisa di-reschedule.';
        }

        if (! self::isBeforeUserRescheduleCutoff($appointment)) {
            return 'Reschedule user hanya tersedia maksimal H-24 sebelum sesi.';
        }

        return null;
    }

    private static function expertRescheduleDisabledReason(Appointment $appointment, bool $hasActiveRequest, int $remaining): ?string
    {
        if ($hasActiveRequest) {
            return 'Request reschedule aktif sedang diproses.';
        }

        if ($remaining <= 0) {
            return 'Kuota reschedule expert sudah habis.';
        }

        if ($appointment->status?->isFinal()) {
            return 'Booking final tidak bisa di-reschedule.';
        }

        if (! self::isBeforeExpertRescheduleCutoff($appointment)) {
            return 'Proposal reschedule expert hanya tersedia maksimal H-24 sebelum sesi. Gunakan chat untuk koordinasi jadwal.';
        }

        return null;
    }

    private static function approveBookingDisabledReason(
        Appointment $appointment,
        AppointmentSessionWindow $sessionWindow,
    ): ?string {
        if ($appointment->status !== AppointmentStatus::PendingExpert) {
            return 'Booking tidak sedang menunggu konfirmasi expert.';
        }

        if (! $sessionWindow->startsAt->isFuture()) {
            return 'Jadwal booking sudah lewat. Koordinasikan jadwal baru melalui chat sebelum booking dikonfirmasi.';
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

    private static function isBeforeExpertRescheduleCutoff(Appointment $appointment): bool
    {
        return Carbon::parse(
            $appointment->appointment_date?->toDateString().' '.$appointment->start_time,
            config('app.timezone'),
        )->subDay()->isFuture();
    }

    private static function activeRescheduleWaitingOn(Appointment $appointment): ?string
    {
        return $appointment->rescheduleRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->latest()
            ->value('waiting_on');
    }

    private static function approvedReschedulesRemaining(Appointment $appointment, string $role): int
    {
        $used = $appointment->rescheduleRequests()
            ->where('requested_by_role', $role)
            ->where('status', 'approved')
            ->count();

        return max(0, self::MAX_APPROVED_RESCHEDULES_PER_ROLE - $used);
    }
}
