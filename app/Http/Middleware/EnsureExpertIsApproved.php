<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\ExpertStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureExpertIsApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $expert = $user->expert;

        if (! $expert || $expert->status !== ExpertStatus::Approved) {
            return redirect()->route('expert.onboarding.pending');
        }

        return $next($request);
    }
}
