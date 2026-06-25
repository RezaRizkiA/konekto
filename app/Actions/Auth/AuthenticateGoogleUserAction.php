<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;

final class AuthenticateGoogleUserAction
{
    public function handle(SocialiteUser $googleUser): User
    {
        $providerId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($providerId === '' || $email === '') {
            throw ValidationException::withMessages([
                'oauth' => 'Google did not provide the account information required to sign in.',
            ]);
        }

        $socialAccount = SocialAccount::query()
            ->with('user')
            ->where('provider_name', 'google')
            ->where('provider_id', $providerId)
            ->first();

        if ($socialAccount !== null) {
            if ($socialAccount->user === null) {
                throw ValidationException::withMessages([
                    'oauth' => 'This Google connection is no longer available. Please contact support.',
                ]);
            }

            return $socialAccount->user;
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'oauth' => 'An account with this email already exists. Sign in with your password to connect Google safely.',
            ]);
        }

        $user = DB::transaction(function () use ($googleUser, $providerId, $email): User {
            $user = User::create([
                'name' => $this->resolveName($googleUser, $email),
                'username' => $this->generateUsername($email),
                'email' => $email,
                'password' => Hash::make(Str::password(40)),
                'avatar' => $googleUser->getAvatar(),
                'timezone' => 'Asia/Jakarta',
                'status' => UserStatus::Active,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('user');

            $user->socialAccounts()->create([
                'provider_name' => 'google',
                'provider_id' => $providerId,
            ]);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }

    private function resolveName(SocialiteUser $googleUser, string $email): string
    {
        $name = trim(strip_tags((string) $googleUser->getName()));

        return $name !== '' ? $name : Str::before($email, '@');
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
        $counter = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.$counter;
            $counter++;
        }

        return $username;
    }
}
