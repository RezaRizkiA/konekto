<?php

declare(strict_types=1);

namespace App\Actions\Auth;

final class ResolveAuthRedirectPathAction
{
    public function handle(?string $redirectTo, string $fallback): string
    {
        $redirectTo = is_string($redirectTo) ? trim($redirectTo) : null;

        if (
            $redirectTo === null ||
            $redirectTo === '' ||
            ! str_starts_with($redirectTo, '/') ||
            str_starts_with($redirectTo, '//') ||
            str_contains($redirectTo, '\\') ||
            preg_match('/[\x00-\x1F\x7F]/', $redirectTo) === 1
        ) {
            return $fallback;
        }

        $parts = parse_url($redirectTo);

        if (
            $parts === false ||
            isset($parts['scheme']) ||
            isset($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass'])
        ) {
            return $fallback;
        }

        return $redirectTo;
    }
}
