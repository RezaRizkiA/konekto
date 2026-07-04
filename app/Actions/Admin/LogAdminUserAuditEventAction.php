<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\AdminUserAuditEvent;
use App\Models\User;

final class LogAdminUserAuditEventAction
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        User $actor,
        User $target,
        string $action,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        array $metadata = [],
    ): AdminUserAuditEvent {
        return AdminUserAuditEvent::query()->create([
            'actor_id' => $actor->id,
            'target_user_id' => $target->id,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'metadata' => [
                ...$metadata,
                'target_snapshot' => [
                    'id' => $target->id,
                    'name' => $target->name,
                    'email' => $target->email,
                ],
                'actor_snapshot' => [
                    'id' => $actor->id,
                    'name' => $actor->name,
                    'email' => $actor->email,
                ],
            ],
            'occurred_at' => now(),
        ]);
    }
}
