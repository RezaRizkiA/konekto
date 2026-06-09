<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\User;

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
     * @return list<string>
     */
    public static function availableActions(Appointment $appointment, ?User $viewer = null): array
    {
        if (! self::isPaid($appointment) || ! self::viewerOwnsAppointment($appointment, $viewer)) {
            return [];
        }

        $actions = [self::CONTACT_SUPPORT];

        if (! $appointment->status?->isFinal()) {
            $actions[] = self::REQUEST_RESCHEDULE;
        }

        if (self::canRequestRefund($appointment)) {
            $actions[] = self::REQUEST_REFUND;
        }

        return $actions;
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
}
