<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Enums\ExpertStatus;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class SubmitApplicationAction
{
    public function handle(User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();

        if (!filled($expert->profession) || !filled($expert->bio)) {
            throw new RuntimeException('Profile not complete.');
        }

        if ($expert->skills()->count() === 0) {
            throw new RuntimeException('Skills not set.');
        }

        DB::transaction(function () use ($user, $expert): void {
            $user->update(['onboarding_completed' => true]);
            $expert->update(['status' => ExpertStatus::Pending]);
        });
    }
}
