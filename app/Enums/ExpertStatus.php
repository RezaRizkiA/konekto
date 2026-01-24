<?php

namespace App\Enums;

enum ExpertStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Tidak Aktif',
            self::Pending => 'Menunggu Verifikasi',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Active => 'green',
            self::Inactive => 'gray',
            self::Pending => 'yellow',
            self::Suspended => 'red',
        };
    }
}
