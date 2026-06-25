<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\AvailabilityStatus;
use App\Enums\ExpertStatus;
use App\Enums\UserStatus;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

final class CreateExpertAccountAction
{
    public function handle(array $data): User
    {
        $user = $this->createUserWithRole($data);
        event(new Registered($user));

        return $user;
    }

    private function createUserWithRole(array $data): User
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data): User {
                    $user = User::create([
                        'name'                 => $data['name'],
                        'username'             => $this->generateUsername($data['email']),
                        'email'                => $data['email'],
                        'phone'                => null,
                        'password'             => Hash::make($data['password']),
                        'timezone'             => 'Asia/Jakarta',
                        'status'               => UserStatus::Active,
                        'onboarding_completed' => false,
                    ]);

                    $user->assignRole('expert');

                    Expert::create([
                        'user_id'             => $user->id,
                        'slug'                => Str::slug($data['name']) . '-' . Str::random(6),
                        'availability_status' => AvailabilityStatus::Offline,
                        'rating'              => 0,
                        'total_appointments'  => 0,
                        'total_reviews'       => 0,
                        'status'              => ExpertStatus::Pending,
                        'is_trusted'          => false,
                    ]);

                    return $user;
                });
            } catch (QueryException $exception) {
                if (!$this->isUsernameUniqueConstraintViolation($exception) || $attempt === $maxAttempts) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to create a unique username.');
    }

    private function generateUsername(string $email): string
    {
        $base = Str::of(Str::before($email, '@'))
            ->lower()
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();

        if ($base === '') {
            $base = 'user';
        }

        $username = $base;
        $counter  = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base . $counter;
            $counter++;
        }

        return $username;
    }

    private function isUsernameUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message  = $exception->getMessage();

        return in_array($sqlState, ['23000', '23505'], true) && (
            str_contains($message, 'users_username_unique') ||
            str_contains($message, 'users.username')
        );
    }
}
