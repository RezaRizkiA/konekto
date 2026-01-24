<?php

namespace App\Policies;

use App\Models\User;

class AdminPolicy
{
    /**
     * Determine if user can access admin panel.
     */
    public function viewDashboard(User $user): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Determine if user can manage users.
     */
    public function manageUsers(User $user): bool
    {
        return $user->hasPermissionTo('users.view');
    }

    /**
     * Determine if user can manage clients.
     */
    public function manageClients(User $user): bool
    {
        return $user->hasPermissionTo('clients.view');
    }

    /**
     * Determine if user can manage experts.
     */
    public function manageExperts(User $user): bool
    {
        return $user->hasPermissionTo('experts.view');
    }

    /**
     * Determine if user can manage categories.
     */
    public function manageCategories(User $user): bool
    {
        return $user->hasPermissionTo('categories.view');
    }

    /**
     * Determine if user can manage transactions.
     */
    public function manageTransactions(User $user): bool
    {
        return $user->hasPermissionTo('transactions.view');
    }

    /**
     * Determine if user can manage settings.
     */
    public function manageSettings(User $user): bool
    {
        return $user->hasPermissionTo('settings.view');
    }
}
