<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertIsApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Jika belum disetujui admin, tendang balik ke halaman pending
        if ($user && $user->hasRole('expert')) {
            $expertStatus = $user->expert?->status;

            if ($expertStatus === 'pending') {
                if ($request->routeIs('expert.dashboard') || $request->routeIs('expert.onboarding.pending')) {
                    return $next($request);
                }
            }
            return redirect()->route('expert.onboarding.pending');
        }

        return $next($request);
    }
}
