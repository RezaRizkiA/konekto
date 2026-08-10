<?php

declare(strict_types=1);

namespace App\Actions\Experts\Onboarding;

use App\Models\Expert;
use App\Models\User;

final class SaveProfileAction
{
    public function handle(array $data, User $user): void
    {
        Expert::updateOrCreate(
            ['user_id' => $user->id],
            [
                'profession'          => $data['profession'],
                'linkedin_url'        => $data['linkedin_url'],
                'portfolio_url'       => $data['portfolio_url'] ?? null,
                'years_of_experience' => (int) $data['years_of_experience'],
                'bio'                 => $data['bio'],
            ]
        );
    }
}
