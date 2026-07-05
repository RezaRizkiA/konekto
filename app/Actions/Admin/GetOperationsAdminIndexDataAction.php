<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Models\AdminUserAuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class GetOperationsAdminIndexDataAction
{
    public function __construct(
        private readonly GetAdminManagementDataAction $managementData,
    ) {}

    /**
     * @param  array{search: string|null, deleted: string}  $filters
     * @return array<string, mixed>
     */
    public function handle(array $filters): array
    {
        $delegable = $this->managementData->delegableOperationsAdminPermissions();
        $delegableNames = $delegable->pluck('name')->all();
        $delegableCount = count($delegableNames);

        $query = User::query()
            ->select([
                'id', 'name', 'username', 'email', 'phone',
                'status', 'email_verified_at', 'created_at', 'deleted_at',
            ])
            ->with(['roles:id,name', 'permissions:id,name'])
            ->latest('created_at');

        $this->applyDeletedFilter($query, $filters['deleted']);
        $query->role('operations_admin');
        $this->applySearch($query, $filters['search']);

        $summaryQuery = clone $query;

        $role = \Spatie\Permission\Models\Role::query()
            ->where('name', 'operations_admin')
            ->where('guard_name', 'web')
            ->first();
        $roleDefault = $role
            ? array_values(array_intersect($role->permissions()->pluck('name')->all(), $delegableNames))
            : [];

        return [
            'users' => $query->paginate(15)->withQueryString()->through(
                fn (User $user): array => $this->row($user, $delegableNames, $delegableCount),
            ),
            'filters' => $filters,
            'summary' => $this->summary($summaryQuery),
            'delegablePermissions' => $delegable->map(fn ($permission): array => [
                'name' => $permission->name,
                'label' => str($permission->name)->after('.')->headline()->toString(),
                'group' => str($permission->name)->before('.')->headline()->toString(),
            ])->values()->all(),
            'roleDefaultPermissions' => $roleDefault,
            'delegableCount' => $delegableCount,
            'statusOptions' => array_map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], UserStatus::cases()),
            'deletedOptions' => [
                ['value' => 'without', 'label' => 'Aktif saja'],
                ['value' => 'with', 'label' => 'Termasuk terhapus'],
                ['value' => 'only', 'label' => 'Terhapus saja'],
            ],
        ];
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        if ($search === null) {
            return;
        }

        $term = trim($search);
        $query->where(fn (Builder $builder) => $builder
            ->where('name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('username', 'like', "%{$term}%"));
    }

    private function applyDeletedFilter(Builder $query, string $deleted): void
    {
        if ($deleted === 'with') {
            $query->withTrashed();
        }

        if ($deleted === 'only') {
            $query->onlyTrashed();
        }
    }

    /**
     * @param  string[]  $delegableNames
     * @return array<string, mixed>
     */
    private function row(User $user, array $delegableNames, int $delegableCount): array
    {
        $effectiveCount = count(array_intersect(
            $user->getAllPermissions()->pluck('name')->all(),
            $delegableNames,
        ));

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status?->value ?? (string) $user->status,
            'roles' => $user->roles->pluck('name')->values(),
            'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
            'createdAt' => $user->created_at?->format('d M Y'),
            'deletedAt' => $user->deleted_at?->format('d M Y H:i'),
            'permissionCount' => $effectiveCount,
            'delegableCount' => $delegableCount,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('status', UserStatus::Active->value)
                ->whereNotNull('email_verified_at')
                ->count(),
            'needsAttention' => (clone $query)
                ->whereIn('status', [UserStatus::Suspended->value, UserStatus::Banned->value])
                ->count(),
        ];
    }
}
