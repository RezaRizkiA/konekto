<?php

declare(strict_types=1);

namespace App\Enums;

enum ParticipantRole: string
{
    case Organizer = 'organizer';
    case Participant = 'participant';

    public function label(): string
    {
        return match ($this) {
            self::Organizer => 'Penyelenggara',
            self::Participant => 'Peserta',
        };
    }
}
