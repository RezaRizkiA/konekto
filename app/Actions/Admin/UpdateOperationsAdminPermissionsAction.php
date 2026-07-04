<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class UpdateOperationsAdminPermissionsAction
{
    public function __construct(
        private LogAdminUserAuditEventAction $audit,
        private GetAdminManagementDataAction $managementData,
    ) {}

    /**
     * @param  string[]  $permissions
     */
    public function handle(User $actor, User $target, array $permissions): void
    {
        $allowed = $this->managementData
            ->delegableOperationsAdminPermissions()
            ->pluck('name')
            ->all();

        $validPermissions = array_values(array_intersect($permissions, $allowed));

        DB::transaction(function () use ($actor, $target, $validPermissions, $allowed): void {
            $before = array_values(array_intersect(
                $target->getAllPermissions()->pluck('name')->all(),
                $allowed,
            ));

            // Revoke delegable permissions not in selection, grant selected ones
            $toRevoke = array_diff($allowed, $validPermissions);
            if (! empty($toRevoke)) {
                $target->revokePermissionTo($toRevoke);
            }

            if (! empty($validPermissions)) {
                $target->givePermissionTo($validPermissions);
            }

            $this->audit->handle(
                actor: $actor,
                target: $target,
                action: 'operations_admin_permissions_updated',
                before: ['permissions' => $before],
                after: ['permissions' => $validPermissions],
            );
        });
    }
}
