<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class DeleteOperationsAdminAction
{
    public function __construct(
        private LogAdminUserAuditEventAction $audit,
    ) {}

    public function handle(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $before = [
                'deleted_at' => $target->deleted_at?->toISOString(),
            ];

            $target->delete();

            $this->audit->handle(
                actor: $actor,
                target: $target,
                action: 'operations_admin_soft_deleted',
                before: $before,
                after: [
                    'deleted_at' => $target->refresh()->deleted_at?->toISOString(),
                ],
            );
        });
    }
}
