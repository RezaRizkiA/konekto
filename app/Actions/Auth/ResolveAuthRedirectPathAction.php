<?php

declare(strict_types=1);

namespace App\Actions\Auth;

final class ResolveAuthRedirectPathAction
{
    public function handle(?string $redirectTo, string $fallback): string
    {
        if (
            ! is_string($redirectTo) ||
            $redirectTo === '' ||
            ! str_starts_with($redirectTo, '/') ||
            str_starts_with($redirectTo, '//')
        ) {
            return $fallback;
        }

        return $redirectTo;
    }
}
