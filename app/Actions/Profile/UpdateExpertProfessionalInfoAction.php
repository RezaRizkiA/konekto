<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;

final readonly class UpdateExpertProfessionalInfoAction
{
    /**
     * Update professional profile details for expert user.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): void
    {
        $expert = $user->expert;

        if ($expert !== null) {
            $expert->update($data);
        }
    }
}
