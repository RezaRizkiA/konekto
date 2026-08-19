<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\User;

final class ResolveOnboardingStepAction
{
    public function handle(User $user): string
    {
        $expert = $user->expert;

        if (
            $expert === null ||
            ! filled($expert->profession) ||
            ! filled($expert->linkedin_url) ||
            $expert->years_of_experience === null ||
            ! filled($expert->bio)
        ) {
            return 'expert.onboarding.profile';
        }

        if ($expert->skills()->count() === 0) {
            return 'expert.onboarding.skills';
        }

        if ($expert->availabilities()->where('is_available', true)->count() === 0) {
            return 'expert.onboarding.availability';
        }

        if ($expert->consultationPackages()->active()->whereNotNull('subcategory_id')->count() === 0) {
            return 'expert.onboarding.packages';
        }

        return 'expert.onboarding.verification';
    }
}
