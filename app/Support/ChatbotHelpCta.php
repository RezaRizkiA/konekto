<?php

declare(strict_types=1);

namespace App\Support;

final class ChatbotHelpCta
{
    /**
     * @return array<int, string>
     */
    public static function allowedRoutes(): array
    {
        return [
            'experts.index',
            'user.appointments.index',
            'profile.edit',
        ];
    }
}
