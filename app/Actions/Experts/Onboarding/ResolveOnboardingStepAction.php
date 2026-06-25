<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\User;

final class ResolveOnboardingStepAction
{
    public function handle(User $user): string
    {
        $expert = $user->expert;

        if ($expert === null || !filled($expert->profession) || !filled($expert->bio)) {
            return 'expert.onboarding.profile';
        }

        if ($expert->skills()->count() === 0) {
            return 'expert.onboarding.skills';
        }

        return 'expert.onboarding.review';
    }
}
