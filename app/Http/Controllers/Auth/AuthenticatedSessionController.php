<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(
        LoginRequest $request,
        ResolveAuthRedirectPathAction $resolveAuthRedirectPath,
    ): RedirectResponse {
        $request->authenticate();

        $request->session()->regenerate();

        $redirectTo = $resolveAuthRedirectPath->handle(
            redirectTo: $request->input('redirect_to'),
            fallback: route('experts.index'),
        );

        return redirect()->intended($redirectTo);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
