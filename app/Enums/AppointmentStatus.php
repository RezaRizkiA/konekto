<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case PendingInternalApproval = 'pending_internal_approval';
    case PendingExpert = 'pending_expert';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::PendingInternalApproval => 'Menunggu Persetujuan Internal',
            self::PendingExpert => 'Menunggu Konfirmasi Expert',
            self::Confirmed => 'Terkonfirmasi',
            self::InProgress => 'Sedang Berlangsung',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PendingInternalApproval => 'yellow',
            self::PendingExpert => 'orange',
            self::Confirmed => 'blue',
            self::InProgress => 'indigo',
            self::Completed => 'green',
            self::Cancelled => 'gray',
            self::Rejected => 'red',
        };
    }

    public function isPending(): bool
    {
        return in_array($this, [
            self::PendingInternalApproval,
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
        ]);
    }
}
