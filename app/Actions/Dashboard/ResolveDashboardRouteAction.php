<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\ExpertStatus;
use App\Models\User;

final class ResolveDashboardRouteAction
{
    public function handle(User $user): string
    {
        if ($user->hasRole('admin')) {
            return 'admin.dashboard';
        }

        if ($user->hasRole('user')) {
            return 'user.dashboard';
        }

        if ($user->hasRole('client_owner')) {
            return 'welcome';
        }

        if ($user->hasRole('expert')) {
            $expertStatus = $user->expert?->status;

            if (in_array($expertStatus, [ExpertStatus::Pending, ExpertStatus::Rejected], true)) {
                return 'expert.onboarding.pending';
            }

            return 'expert.dashboard';
        }

        if ($user->hasRole('operations_admin')) {
            return 'operations-admin.dashboard';
        }

        return 'welcome';
    }
}
