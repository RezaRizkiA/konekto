<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserOAuthCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

final class GoogleCalendarController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/calendar.events'])
            ->with([
                'access_type' => 'offline',
                'prompt' => 'consent',
            ])
            ->redirectUrl(route('expert.google-calendar.callback'))
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl(route('expert.google-calendar.callback'))
                ->user();

            UserOAuthCredential::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'provider_name' => 'google',
                ],
                [
                    'access_token' => $googleUser->token,
                    'refresh_token' => $googleUser->refreshToken ?? null, // could be null if already authorized without prompt=consent
                    'expires_at' => now()->addSeconds((int) $googleUser->expiresIn),
                    'scopes' => ['https://www.googleapis.com/auth/calendar.events'],
                ]
            );

            $user->update(['calendar_connected' => true]);

            return redirect()
                ->route('expert.dashboard')
                ->with('success', 'Akun Google Calendar berhasil dihubungkan.');

        } catch (\Throwable $e) {
            return redirect()
                ->route('expert.dashboard')
                ->with('error', 'Gagal menghubungkan Google Calendar: ' . $e->getMessage());
        }
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        UserOAuthCredential::query()
            ->where('user_id', $user->id)
            ->where('provider_name', 'google')
            ->delete();

        $user->update(['calendar_connected' => false]);

        return redirect()
            ->route('expert.dashboard')
            ->with('success', 'Google Calendar berhasil diputus.');
    }
}
