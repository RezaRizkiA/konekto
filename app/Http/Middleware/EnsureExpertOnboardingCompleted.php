<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertOnboardingCompleted
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only applies to expert role
        if (!$user || !$user->hasRole('expert')) {
            return $next($request);
        }

        $expert = $user->expert;

        // No expert record - should not happen, but handle it
        if (!$expert) {
            return redirect()->route('login');
        }

        // Check if onboarding is complete
        $isOnboardingComplete = !empty($expert->bio)
            && !empty($expert->hourly_rate)
            && $expert->skills()->exists()
            && $expert->availability()->exists();

        if (!$isOnboardingComplete) {
            return redirect()->route('expert.onboarding.show');
        }

        // Onboarding complete but pending verification
        if ($expert->status === 'pending') {
            return redirect()->route('expert.onboarding.show');
        }

        // Expert is suspended or inactive
        if (in_array($expert->status, ['suspended', 'inactive'])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun expert Anda telah dinonaktifkan.']);
        }

        return $next($request);
    }
}
