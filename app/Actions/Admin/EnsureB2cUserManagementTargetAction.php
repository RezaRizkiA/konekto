<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;

final class EnsureB2cUserManagementTargetAction
{
    public function handle(?User $actor, User $target): void
    {
        abort_unless($actor?->hasRole('admin'), 403);
        abort_if($actor->is($target), 403);
        abort_unless($target->hasRole('user'), 403);
    }
}
