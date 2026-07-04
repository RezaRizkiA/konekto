<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class StoreOperationsAdminAction
{
    public function __construct(
        private LogAdminUserAuditEventAction $audit,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string, permissions: string[]}  $data
     */
    public function handle(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data): User {
            $user = User::create([
                'name' => $data['name'],
                'username' => $this->generateUsername($data['email']),
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
            ]);

            $user->assignRole('operations_admin');

            if (! empty($data['permissions'])) {
                $user->givePermissionTo($data['permissions']);
            }

            $this->audit->handle(
                actor: $actor,
                target: $user,
                action: 'operations_admin_created',
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'permissions' => $data['permissions'],
                ],
            );

            return $user;
        });
    }

    /**
     * Generate unique username from email.
     */
    private function generateUsername(string $email): string
    {
        $base = \Illuminate\Support\Str::before($email, '@');
        $base = preg_replace('/[^a-zA-Z0-9_]/', '', $base);
        $base = strtolower($base);

        $username = $base;
        $counter = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.$counter;
            $counter++;
        }

        return $username;
    }
}
