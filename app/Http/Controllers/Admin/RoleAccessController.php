<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\GetAdminManagementDataAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

final class RoleAccessController extends Controller
{
    public function index(Request $request, GetAdminManagementDataAction $action): Response
    {
        return Inertia::render('Admin/Roles/Index', $action->roleAccess($request->query('role')));
    }

    public function update(UpdateRolePermissionsRequest $request, string $roleName): RedirectResponse
    {
        $excluded = ['client_owner', 'employee'];

        /** @var Role $role */
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->whereNotIn('name', $excluded)
            ->firstOrFail();

        if ($role->name === 'admin') {
            abort(403, 'Role admin tidak dapat dimodifikasi.');
        }

        $role->syncPermissions($request->validated('permissions') ?? []);

        return back()->with('success', "Hak akses role {$role->name} berhasil diperbarui.");
    }
}
