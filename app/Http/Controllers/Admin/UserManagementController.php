<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteB2cUserAction;
use App\Actions\Admin\EnsureB2cUserManagementTargetAction;
use App\Actions\Admin\GetAdminUserDetailDataAction;
use App\Actions\Admin\GetAdminUserIndexDataAction;
use App\Actions\Admin\RestoreB2cUserAction;
use App\Actions\Admin\UpdateB2cUserProfileAction;
use App\Actions\Admin\UpdateB2cUserStatusAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUsersRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class UserManagementController extends Controller
{
    public function index(IndexUsersRequest $request, GetAdminUserIndexDataAction $action): Response
    {
        return Inertia::render('Admin/Users/Index', $action->handle($request->filters()));
    }

    public function show(
        User $user,
        EnsureB2cUserManagementTargetAction $authorize,
        GetAdminUserDetailDataAction $action,
    ): Response {
        $authorize->handle(request()->user(), $user);

        return Inertia::render('Admin/Users/Show', $action->handle($user));
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        EnsureB2cUserManagementTargetAction $authorize,
        UpdateB2cUserProfileAction $action,
    ): RedirectResponse {
        $authorize->handle($request->user(), $user);
        abort_if($user->trashed(), 404);

        $action->handle($request->user(), $user, $request->payload());

        return back()->with('success', "Profil user {$user->name} diperbarui.");
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        User $user,
        EnsureB2cUserManagementTargetAction $authorize,
        UpdateB2cUserStatusAction $action,
    ): RedirectResponse {
        $authorize->handle($request->user(), $user);
        abort_if($user->trashed(), 404);

        $action->handle($request->user(), $user, $request->status(), $request->reason());

        return back()->with('success', "Status user {$user->name} diperbarui.");
    }

    public function restore(
        User $user,
        EnsureB2cUserManagementTargetAction $authorize,
        RestoreB2cUserAction $action,
    ): RedirectResponse {
        $actor = request()->user();
        $authorize->handle($actor, $user);
        abort_unless($actor?->can('users.update'), 403);
        abort_unless($user->trashed(), 404);

        $action->handle($actor, $user);

        return back()->with('success', "User {$user->name} dipulihkan.");
    }

    public function destroy(
        User $user,
        EnsureB2cUserManagementTargetAction $authorize,
        DeleteB2cUserAction $action,
    ): RedirectResponse {
        $actor = request()->user();
        $authorize->handle($actor, $user);
        abort_unless($actor?->can('users.delete'), 403);
        abort_if($user->trashed(), 404);

        $action->handle($actor, $user);

        return back()->with('success', "User {$user->name} dihapus.");
    }
}
