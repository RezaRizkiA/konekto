<?php

declare(strict_types=1);

namespace App\Enums;

enum ClientType: string
{
    case PT = 'pt';
    case CV = 'cv';
    case UMK = 'umk';
    case Government = 'government';

    public function label(): string
    {
        return match ($this) {
            self::PT => 'Perseroan Terbatas (PT)',
            self::CV => 'Commanditaire Vennootschap (CV)',
            self::UMK => 'Usaha Mikro Kecil (UMK)',
            self::Government => 'Instansi Pemerintah',
        };
    }
}
