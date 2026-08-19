<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Experts\Onboarding\ResolveOnboardingStepAction;
use App\Enums\ExpertStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertOnboardingCompleted
{
    public function __construct(
        private readonly ResolveOnboardingStepAction $resolveOnboardingStep
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user         = $request->user();
        $currentRoute = $request->route()?->getName();
        $expert       = $user?->expert;

        if (!$user?->hasRole('expert')) {
            return redirect()->route('welcome');
        }

        if (!$user->hasVerifiedEmail()) {
            if ($currentRoute !== 'expert.onboarding.verify_email') {
                return redirect()->route('expert.onboarding.verify_email');
            }

            return $next($request);
        }

        if ($currentRoute === 'expert.onboarding.verify_email') {
            return redirect()->route('expert.onboarding');
        }

        if (!$user->onboarding_completed) {
            $activeStepRoute = $this->resolveOnboardingStep->handle($user);

            $allowedRoutesPerStep = [
                'expert.onboarding.profile' => [
                    'expert.onboarding',
                    'expert.onboarding.profile',
                    'expert.onboarding.profile.save',
                    'expert.onboarding.verify_email',
                ],
                'expert.onboarding.skills' => [
                    'expert.onboarding',
                    'expert.onboarding.skills',
                    'expert.onboarding.skills.save',
                    'expert.onboarding.verify_email',
                ],
                'expert.onboarding.availability' => [
                    'expert.onboarding',
                    'expert.onboarding.availability',
                    'expert.onboarding.availability.save',
                    'expert.onboarding.verify_email',
                ],
                'expert.onboarding.packages' => [
                    'expert.onboarding',
                    'expert.onboarding.packages',
                    'expert.onboarding.packages.store',
                    'expert.onboarding.packages.update',
                    'expert.onboarding.packages.toggle-active',
                    'expert.onboarding.packages.destroy',
                    'expert.onboarding.verify_email',
                ],
                'expert.onboarding.verification' => [
                    'expert.onboarding',
                    'expert.onboarding.verification',
                    'expert.onboarding.submit',
                    'expert.onboarding.packages',
                    'expert.onboarding.packages.store',
                    'expert.onboarding.packages.update',
                    'expert.onboarding.packages.toggle-active',
                    'expert.onboarding.packages.destroy',
                    'expert.onboarding.verify_email',
                ],
            ];

            $allowedForActiveStep = $allowedRoutesPerStep[$activeStepRoute] ?? [
                'expert.onboarding',
                $activeStepRoute,
                'expert.onboarding.verify_email',
            ];

            if (!in_array($currentRoute, $allowedForActiveStep, true)) {
                return redirect()->route($activeStepRoute);
            }

            return $next($request);
        }

        if ($expert !== null && $expert->status === ExpertStatus::Approved) {
            if (str_starts_with((string) $currentRoute, 'expert.onboarding')) {
                return redirect()->route('expert.dashboard');
            }

            return $next($request);
        }

        if (
            $expert !== null &&
            in_array($expert->status, [
                ExpertStatus::Pending,
                ExpertStatus::Rejected,
                ExpertStatus::Suspended,
            ], true)
        ) {
            if ($currentRoute !== 'expert.onboarding.pending') {
                return redirect()->route('expert.onboarding.pending');
            }

            return $next($request);
        }

        return $next($request);
    }
}
