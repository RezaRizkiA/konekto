<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOperationsAdminPermissionsRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class RoleAccessController extends Controller
{
    public function index(GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Roles/Index', $action->roleAccess());
    }

    public function update(UpdateOperationsAdminPermissionsRequest $request): RedirectResponse
    {
        /** @var Role $role */
        $role = Role::query()->where('name', 'operations_admin')->where('guard_name', 'web')->firstOrFail();
        $role->syncPermissions($request->validated('permissions') ?? []);

        return back()->with('success', 'Hak akses operations admin berhasil diperbarui.');
    }
}
