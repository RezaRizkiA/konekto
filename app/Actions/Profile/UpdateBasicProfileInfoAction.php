<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Support\Str;

final readonly class UpdateBasicProfileInfoAction
{
    /**
     * Update basic user profile information.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): void
    {
        if (isset($data['name']) && ($user->name !== $data['name'] || empty($user->username))) {
            $data['username'] = $this->generateUniqueUsername((string) $data['name'], (int) $user->id);
        }

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }

    /**
     * Generate unique username from full name.
     */
    private function generateUniqueUsername(string $name, int $userId): string
    {
        $base = Str::slug($name, '');
        if (empty($base)) {
            $base = 'user';
        }
        $base = strtolower($base);

        $username = $base;
        $counter = 1;

        while (User::query()->where('username', $username)->where('id', '!=', $userId)->exists()) {
            $username = $base.$counter;
            $counter++;
        }

        return $username;
    }
}
