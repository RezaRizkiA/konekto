<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteOperationsAdminAction;
use App\Actions\Admin\EnsureOperationsAdminTargetAction;
use App\Actions\Admin\GetOperationsAdminDetailDataAction;
use App\Actions\Admin\GetOperationsAdminIndexDataAction;
use App\Actions\Admin\RestoreOperationsAdminAction;
use App\Actions\Admin\StoreOperationsAdminAction;
use App\Actions\Admin\UpdateOperationsAdminPermissionsAction;
use App\Actions\Admin\UpdateOperationsAdminProfileAction;
use App\Actions\Admin\UpdateOperationsAdminStatusAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexOperationsAdminsRequest;
use App\Http\Requests\Admin\StoreOperationsAdminRequest;
use App\Http\Requests\Admin\UpdateOperationsAdminPermissionsRequest;
use App\Http\Requests\Admin\UpdateOperationsAdminRequest;
use App\Http\Requests\Admin\UpdateOperationsAdminStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class OperationsAdminController extends Controller
{
    public function index(IndexOperationsAdminsRequest $request, GetOperationsAdminIndexDataAction $action): Response
    {
        return Inertia::render('Admin/OperationsAdmins/Index', $action->handle($request->filters()));
    }

    public function store(
        StoreOperationsAdminRequest $request,
        StoreOperationsAdminAction $action,
    ): RedirectResponse {
        $action->handle($request->user(), $request->payload());

        return back()->with('success', 'Operations admin berhasil dibuat.');
    }

    public function show(
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        GetOperationsAdminDetailDataAction $action,
    ): Response {
        $authorize->handle(request()->user(), $user);

        return Inertia::render('Admin/OperationsAdmins/Show', $action->handle($user));
    }

    public function update(
        UpdateOperationsAdminRequest $request,
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        UpdateOperationsAdminProfileAction $action,
    ): RedirectResponse {
        $authorize->handle($request->user(), $user);
        abort_if($user->trashed(), 404);

        $action->handle($request->user(), $user, $request->payload());

        return back()->with('success', "Profil {$user->name} diperbarui.");
    }

    public function updateStatus(
        UpdateOperationsAdminStatusRequest $request,
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        UpdateOperationsAdminStatusAction $action,
    ): RedirectResponse {
        $authorize->handle($request->user(), $user);
        abort_if($user->trashed(), 404);

        $action->handle($request->user(), $user, $request->status(), $request->reason());

        return back()->with('success', "Status {$user->name} diperbarui.");
    }

    public function updatePermissions(
        UpdateOperationsAdminPermissionsRequest $request,
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        UpdateOperationsAdminPermissionsAction $action,
    ): RedirectResponse {
        $authorize->handle($request->user(), $user);
        abort_if($user->trashed(), 404);

        $action->handle($request->user(), $user, $request->permissions());

        return back()->with('success', "Hak akses {$user->name} diperbarui.");
    }

    public function restore(
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        RestoreOperationsAdminAction $action,
    ): RedirectResponse {
        $actor = request()->user();
        $authorize->handle($actor, $user);
        abort_unless($actor?->can('users.update'), 403);
        abort_unless($user->trashed(), 404);

        $action->handle($actor, $user);

        return back()->with('success', "{$user->name} dipulihkan.");
    }

    public function destroy(
        User $user,
        EnsureOperationsAdminTargetAction $authorize,
        DeleteOperationsAdminAction $action,
    ): RedirectResponse {
        $actor = request()->user();
        $authorize->handle($actor, $user);
        abort_unless($actor?->can('users.delete'), 403);
        abort_if($user->trashed(), 404);

        $action->handle($actor, $user);

        return back()->with('success', "{$user->name} dihapus.");
    }
}
