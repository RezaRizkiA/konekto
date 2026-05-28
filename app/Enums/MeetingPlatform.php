<?php

declare(strict_types=1);

namespace App\Enums;

enum MeetingPlatform: string
{
    case Zoom = 'zoom';
    case GoogleMeet = 'google_meet';
    case MicrosoftTeams = 'microsoft_teams';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Zoom => 'Zoom',
            self::GoogleMeet => 'Google Meet',
            self::MicrosoftTeams => 'Microsoft Teams',
            self::Other => 'Lainnya',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Zoom => 'zoom',
            self::GoogleMeet => 'google-meet',
            self::MicrosoftTeams => 'microsoft-teams',
            self::Other => 'video-camera',
        };
    }
}
