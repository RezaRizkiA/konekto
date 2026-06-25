<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\AvailabilityStatus;
use App\Enums\ExpertStatus;
use App\Enums\UserStatus;
use App\Models\Expert;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;

final class AuthenticateGoogleExpertAction
{
    public function handle(SocialiteUser $googleUser): User
    {
        $providerId = trim((string) $googleUser->getId());
        $email      = strtolower(trim((string) $googleUser->getEmail()));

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

            $user = $socialAccount->user;

            if (!$user->hasRole('expert')) {
                $user->assignRole('expert');
            }

            if ($user->expert === null) {
                Expert::create([
                    'user_id'             => $user->id,
                    'slug'                => Str::slug($user->name) . '-' . Str::random(6),
                    'availability_status' => AvailabilityStatus::Offline,
                    'rating'              => 0,
                    'total_appointments'  => 0,
                    'total_reviews'       => 0,
                    'status'              => ExpertStatus::Pending,
                    'is_trusted'          => false,
                ]);
            }

            return $user;
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'oauth' => 'An account with this email already exists. Please sign in with your password.',
            ]);
        }

        $user = DB::transaction(function () use ($googleUser, $providerId, $email): User {
            $user = User::create([
                'name'                 => $this->resolveName($googleUser, $email),
                'username'             => $this->generateUsername($email),
                'email'                => $email,
                'password'             => Hash::make(Str::password(40)),
                'avatar'               => $googleUser->getAvatar(),
                'timezone'             => 'Asia/Jakarta',
                'status'               => UserStatus::Active,
                'onboarding_completed' => false,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole('expert');

            Expert::create([
                'user_id'             => $user->id,
                'slug'                => Str::slug($user->name) . '-' . Str::random(6),
                'availability_status' => AvailabilityStatus::Offline,
                'rating'              => 0,
                'total_appointments'  => 0,
                'total_reviews'       => 0,
                'status'              => ExpertStatus::Pending,
                'is_trusted'          => false,
            ]);

            $user->socialAccounts()->create([
                'provider_name' => 'google',
                'provider_id'   => $providerId,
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
        $counter  = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base . $counter;
            $counter++;
        }

        return $username;
    }
}
