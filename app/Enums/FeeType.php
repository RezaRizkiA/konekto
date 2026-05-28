<?php

declare(strict_types=1);

namespace App\Enums;

enum FeeType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
    case Tiered = 'tiered';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Persentase',
            self::Fixed => 'Tetap',
            self::Tiered => 'Bertingkat',
        };
    }
}
