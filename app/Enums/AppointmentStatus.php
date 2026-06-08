<?php

declare(strict_types=1);

namespace App\Enums;

enum AppointmentStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingExpert = 'pending_expert';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return __("appointments.status.{$this->value}");
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'yellow',
            self::PendingExpert => 'orange',
            self::Confirmed => 'blue',
            self::InProgress => 'indigo',
            self::Completed => 'green',
            self::Cancelled => 'gray',
            self::Rejected => 'red',
            self::Expired => 'gray',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [
            self::PendingPayment,
            self::PendingExpert,
        ]);
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::Confirmed,
            self::InProgress,
        ]);
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Cancelled,
            self::Rejected,
            self::Expired,
        ]);
    }
}
