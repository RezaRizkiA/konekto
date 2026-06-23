<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(
        LoginRequest $request,
        ResolveAuthRedirectPathAction $resolveAuthRedirectPath,
    ): RedirectResponse {
        try {
            $request->authenticate();
        } catch (ValidationException $exception) {
            return back()
                ->withErrors($exception->errors())
                ->withInput($request->only('email', 'remember'))
                ->with('show_login_modal', true);
        }

        $request->session()->regenerate();

        $redirectTo = $resolveAuthRedirectPath->handle(
            redirectTo: $request->input('redirect_to'),
            fallback: route('experts.index'),
        );

        return redirect()
            ->intended($redirectTo)
            ->with('success', 'Login berhasil. Selamat datang kembali.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()
            ->route('welcome')
            ->with('success', 'Anda berhasil logout.');
    }
}
