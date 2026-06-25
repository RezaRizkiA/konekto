<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\Expert;
use App\Models\User;

final class SaveSkillsAction
{
    public function handle(array $data, User $user): void
    {
        $expert = Expert::where('user_id', $user->id)->firstOrFail();
        $expert->skills()->sync($data['skill_ids']);
    }
}
