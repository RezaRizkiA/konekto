<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class UpdateOperationsAdminStatusAction
{
    public function __construct(
        private LogAdminUserAuditEventAction $audit,
    ) {}

    public function handle(User $actor, User $target, UserStatus $status, ?string $reason): void
    {
        DB::transaction(function () use ($actor, $target, $status, $reason): void {
            $before = $this->snapshot($target);
            $timestamp = now();

            $target->forceFill([
                'status' => $status,
                'inactive_at' => $status === UserStatus::Inactive ? $timestamp : null,
                'suspended_at' => $status === UserStatus::Suspended ? $timestamp : null,
                'suspension_reason' => $status === UserStatus::Suspended ? $reason : null,
                'banned_at' => $status === UserStatus::Banned ? $timestamp : null,
                'banned_reason' => $status === UserStatus::Banned ? $reason : null,
            ])->save();

            $this->audit->handle(
                actor: $actor,
                target: $target,
                action: 'operations_admin_status_updated',
                before: $before,
                after: $this->snapshot($target->refresh()),
                reason: $reason,
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'status' => $user->status?->value ?? (string) $user->status,
            'inactive_at' => $user->inactive_at?->toISOString(),
            'suspended_at' => $user->suspended_at?->toISOString(),
            'suspension_reason' => $user->suspension_reason,
            'banned_at' => $user->banned_at?->toISOString(),
            'banned_reason' => $user->banned_reason,
        ];
    }
}
