<?php

namespace App\Http\Middleware;

use App\Enums\ExpertStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertOnboardingCompleted
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        $currentRoute = $request->route()->getName();

        $expert = $user->expert;

        if (! $user->hasRole('expert')) {
            return redirect()->route('home');
        }

        if (! $user->onboarding_completed) {
            if ($currentRoute !== 'expert.onboarding') {
                return redirect()->route('expert.onboarding');
            }

            return $next($request);
        }

        if ($expert && $expert->status === ExpertStatus::Pending) {
            if ($currentRoute !== 'expert.onboarding.pending') {
                return redirect()->route('expert.onboarding.pending');
            }

            return $next($request);
        }

        return $next($request);
    }
}
