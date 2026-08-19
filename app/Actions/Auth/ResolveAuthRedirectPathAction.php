<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\ExpertStatus;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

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
            $resolvedPath = $fallback;
        } else {
            $parts = parse_url($redirectTo);

            if (
                $parts === false ||
                isset($parts['scheme']) ||
                isset($parts['host']) ||
                isset($parts['user']) ||
                isset($parts['pass'])
            ) {
                $resolvedPath = $fallback;
            } else {
                $resolvedPath = $redirectTo;
            }
        }

        // If the user is logged in and the target is the landing page "/",
        // redirect them to their role-specific route instead.
        if (Auth::check() && ($resolvedPath === '/' || $resolvedPath === route('welcome', [], false) || $resolvedPath === route('welcome', [], true))) {
            /** @var User $user */
            $user = Auth::user();

            if ($user->hasRole('admin')) {
                return route('admin.dashboard');
            }

            if ($user->hasRole('operations_admin')) {
                return route('admin.dashboard');
            }

            if ($user->hasRole('expert')) {
                if (! $user->hasVerifiedEmail()) {
                    return route('expert.onboarding.verify_email');
                }

                if (! $user->onboarding_completed) {
                    return route('expert.onboarding');
                }

                $expert = $user->expert;
                if ($expert && $expert->isApproved()) {
                    return route('experts.show', $expert->slug);
                }

                if ($expert && in_array($expert->status, [ExpertStatus::Pending, ExpertStatus::Rejected], true)) {
                    return route('expert.onboarding.pending');
                }

                return route('expert.dashboard');
            }

            if ($user->hasRole('user')) {
                return route('experts.index');
            }
        }

        return $resolvedPath;
    }
}
