<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class UpdateOperationsAdminProfileAction
{
    public function __construct(
        private LogAdminUserAuditEventAction $audit,
    ) {}

    /**
     * @param  array{name: string, phone: string|null, timezone: string, locale: string}  $data
     */
    public function handle(User $actor, User $target, array $data): void
    {
        DB::transaction(function () use ($actor, $target, $data): void {
            $before = $this->snapshot($target);

            $target->forceFill($data)->save();

            $this->audit->handle(
                actor: $actor,
                target: $target,
                action: 'operations_admin_profile_updated',
                before: $before,
                after: $this->snapshot($target->refresh()),
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'phone' => $user->phone,
            'timezone' => $user->timezone,
            'locale' => $user->locale,
        ];
    }
}
