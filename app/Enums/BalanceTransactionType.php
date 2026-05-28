<?php

declare(strict_types=1);

namespace App\Enums;

enum BalanceTransactionType: string
{
    case Topup = 'topup';
    case Deduction = 'deduction';
    case Refund = 'refund';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Topup => 'Top Up',
            self::Deduction => 'Pengurangan',
            self::Refund => 'Pengembalian',
            self::Adjustment => 'Penyesuaian',
        };
    }

    public function isCredit(): bool
    {
        return in_array($this, [self::Topup, self::Refund]);
    }

    public function isDebit(): bool
    {
        return in_array($this, [self::Deduction]);
    }
}
