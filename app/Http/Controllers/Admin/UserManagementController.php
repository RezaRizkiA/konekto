<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUsersRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class UserManagementController extends Controller
{
    public function index(IndexUsersRequest $request, GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Users/Index', $action->users($request->filters(), 'user'));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $this->authorizeB2cUserManagement($request->user(), $user);

        $status = $request->status();
        $timestamp = now();

        $user->forceFill([
            'status' => $status,
            'inactive_at' => $status === UserStatus::Inactive ? $timestamp : null,
            'suspended_at' => $status === UserStatus::Suspended ? $timestamp : null,
            'suspension_reason' => $status === UserStatus::Suspended ? 'Suspended by superadmin.' : null,
            'banned_at' => $status === UserStatus::Banned ? $timestamp : null,
            'banned_reason' => $status === UserStatus::Banned ? 'Banned by superadmin.' : null,
        ])->save();

        return back()->with('success', "Status user {$user->name} diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeB2cUserManagement(request()->user(), $user);
        abort_unless(request()->user()?->can('users.delete'), 403);

        $user->delete();

        return back()->with('success', "User {$user->name} dihapus.");
    }

    private function authorizeB2cUserManagement(?User $actor, User $target): void
    {
        abort_unless($actor?->hasRole('admin'), 403);
        abort_if($actor->is($target), 403);
        abort_unless($target->hasRole('user'), 403);
    }
}
