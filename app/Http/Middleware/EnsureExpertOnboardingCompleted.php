<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ExpertStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertOnboardingCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user         = $request->user();
        $currentRoute = $request->route()->getName();
        $expert       = $user->expert;

        if (!$user->hasRole('expert')) {
            return redirect()->route('home');
        }

        if (!$user->onboarding_completed) {
            $allowedRoutes = [
                'expert.onboarding',
                'expert.onboarding.profile',
                'expert.onboarding.profile.save',
                'expert.onboarding.skills',
                'expert.onboarding.skills.save',
                'expert.onboarding.availability',
                'expert.onboarding.availability.save',
                'expert.onboarding.packages',
                'expert.onboarding.packages.save',
                'expert.onboarding.review',
                'expert.onboarding.submit',
                'expert.onboarding.pending',
                'expert.onboarding.verify_email',
            ];

            if (!in_array($currentRoute, $allowedRoutes, true)) {
                return redirect()->route('expert.onboarding');
            }

            return $next($request);
        }

        if (
            $expert !== null &&
            in_array($expert->status, [ExpertStatus::Pending, ExpertStatus::Rejected], true)
        ) {
            if ($currentRoute !== 'expert.onboarding.pending') {
                return redirect()->route('expert.onboarding.pending');
            }

            return $next($request);
        }

        return $next($request);
    }
}
