<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateGoogleExpertAction;
use App\Actions\Auth\AuthenticateGoogleUserAction;
use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

final class GoogleAuthController extends Controller
{
    public function redirect(Request $request, ResolveAuthRedirectPathAction $resolveAuthRedirectPath): RedirectResponse
    {
        $request->session()->put(
            'oauth.google.redirect_to',
            $resolveAuthRedirectPath->handle(
                $request->query('redirect_to'),
                route('experts.index', absolute: false)
            )
        );

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(
        Request $request,
        AuthenticateGoogleUserAction $authenticateGoogleUser,
        ResolveAuthRedirectPathAction $resolveAuthRedirectPath,
    ): RedirectResponse {
        try {
            $user = $authenticateGoogleUser->handle(Socialite::driver('google')->user());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('register', ['redirect_to' => $request->session()->get('oauth.google.redirect_to')])
                ->withErrors($exception->errors());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('register', ['redirect_to' => $request->session()->get('oauth.google.redirect_to')])
                ->withErrors(['oauth' => 'Google sign-in could not be completed. Please try again.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $redirectTo = $resolveAuthRedirectPath->handle(
            $request->session()->pull('oauth.google.redirect_to'),
            route('experts.index', absolute: false)
        );

        return redirect()->to($redirectTo)->with('success', 'Signed in with Google successfully.');
    }

    public function expertRedirect(Request $request): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function expertCallback(
        Request $request,
        AuthenticateGoogleExpertAction $action,
    ): RedirectResponse {
        try {
            $user = $action->handle(Socialite::driver('google')->user());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('register.expert')
                ->withErrors($exception->errors());
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('register.expert')
                ->withErrors(['oauth' => 'Google sign-in could not be completed. Please try again.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('expert.onboarding');
    }
}
