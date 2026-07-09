<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Challenge = 'challenge';

    public function label(): string
    {
        return __("payments.status.{$this->value}");
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Paid => 'green',
            self::Failed => 'red',
            self::Refunded => 'blue',
            self::Cancelled => 'gray',
            self::Expired => 'gray',
            self::Challenge => 'orange',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Paid,
            self::Refunded,
            self::Cancelled,
            self::Expired,
        ]);
    }
}
