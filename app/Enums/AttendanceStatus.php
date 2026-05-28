<?php

declare(strict_types=1);

namespace App\Enums;

enum AttendanceStatus: string
{
    case Invited = 'invited';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Diundang',
            self::Confirmed => 'Dikonfirmasi',
            self::Declined => 'Menolak',
            self::Attended => 'Hadir',
            self::NoShow => 'Tidak Hadir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Invited => 'blue',
            self::Confirmed => 'green',
            self::Declined => 'red',
            self::Attended => 'green',
            self::NoShow => 'gray',
        };
    }
}
