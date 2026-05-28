<?php

declare(strict_types=1);

namespace App\Enums;

enum AppointmentType: string
{
    case Consultation = 'consultation';
    case Mentoring = 'mentoring';
    case Training = 'training';
    case Workshop = 'workshop';

    public function label(): string
    {
        return match ($this) {
            self::Consultation => 'Konsultasi',
            self::Mentoring => 'Mentoring',
            self::Training => 'Pelatihan',
            self::Workshop => 'Workshop',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Consultation => 'chat-bubble-left-right',
            self::Mentoring => 'academic-cap',
            self::Training => 'presentation-chart-line',
            self::Workshop => 'user-group',
        };
    }
}
