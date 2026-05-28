<?php

declare(strict_types=1);

namespace App\Enums;

enum PackageDifficultyLevel: string
{
    case Basic = 'basic';
    case Standard = 'standard';
    case Advanced = 'advanced';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Basic',
            self::Standard => 'Standard',
            self::Advanced => 'Advanced',
            self::Custom => 'Custom',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Basic => 'Untuk masalah ringan / pertanyaan spesifik',
            self::Standard => 'Untuk masalah sedang / butuh analisis',
            self::Advanced => 'Untuk masalah kompleks / butuh arahan mendalam',
            self::Custom => 'Paket layanan khusus',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Basic => 'gray',
            self::Standard => 'blue',
            self::Advanced => 'purple',
            self::Custom => 'orange',
        };
    }
}
