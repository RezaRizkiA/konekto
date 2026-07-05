<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Models\AdminUserAuditEvent;
use App\Models\User;

final class GetOperationsAdminDetailDataAction
{
    public function __construct(
        private readonly GetAdminManagementDataAction $managementData,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user): array
    {
        $user->load(['roles:id,name', 'permissions:id,name']);

        $delegable = $this->managementData->delegableOperationsAdminPermissions();
        $delegableNames = $delegable->pluck('name')->all();

        $role = \Spatie\Permission\Models\Role::query()
            ->where('name', 'operations_admin')
            ->where('guard_name', 'web')
            ->first();
        $roleDefault = $role
            ? array_values(array_intersect($role->permissions()->pluck('name')->all(), $delegableNames))
            : [];

        $directPermissions = $user->permissions->pluck('name')->all();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status?->value ?? (string) $user->status,
                'roles' => $user->roles->pluck('name')->values(),
                'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
                'lastLoginAt' => $user->last_login_at?->format('d M Y H:i'),
                'createdAt' => $user->created_at?->format('d M Y H:i'),
                'deletedAt' => $user->deleted_at?->format('d M Y H:i'),
                'inactiveAt' => $user->inactive_at?->format('d M Y H:i'),
                'suspendedAt' => $user->suspended_at?->format('d M Y H:i'),
                'suspensionReason' => $user->suspension_reason,
                'bannedAt' => $user->banned_at?->format('d M Y H:i'),
                'bannedReason' => $user->banned_reason,
                'timezone' => $user->timezone,
                'locale' => in_array($user->locale, ['id', 'en'], true) ? $user->locale : 'id',
            ],
            'permissions' => [
                'current' => array_values(array_intersect($directPermissions, $delegableNames)),
                'roleDefault' => $roleDefault,
                'delegable' => $delegable->map(fn ($permission): array => [
                    'name' => $permission->name,
                    'label' => str($permission->name)->after('.')->headline()->toString(),
                    'group' => str($permission->name)->before('.')->headline()->toString(),
                ])->values()->all(),
            ],
            'auditEvents' => $this->auditEvents($user),
            'statusOptions' => array_map(fn (UserStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], UserStatus::cases()),
            'localeOptions' => [
                ['value' => 'id', 'label' => 'Indonesia'],
                ['value' => 'en', 'label' => 'English'],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function auditEvents(User $user): array
    {
        return AdminUserAuditEvent::query()
            ->select(['id', 'actor_id', 'target_user_id', 'action', 'reason', 'metadata', 'occurred_at'])
            ->with('actor:id,name,email')
            ->where('target_user_id', $user->id)
            ->latest('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn (AdminUserAuditEvent $event): array => [
                'id' => $event->id,
                'action' => $event->action,
                'reason' => $event->reason,
                'actorName' => $event->actor?->name ?? (string) data_get($event->metadata, 'actor_snapshot.name', 'System'),
                'actorEmail' => $event->actor?->email ?? data_get($event->metadata, 'actor_snapshot.email'),
                'occurredAt' => $event->occurred_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }
}
