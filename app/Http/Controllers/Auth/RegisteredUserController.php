<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterUserAction;
use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration type selection page.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle user registration.
     */
    public function store(
        RegisterUserRequest $request,
        RegisterUserAction $registerUserAction,
        ResolveAuthRedirectPathAction $resolveAuthRedirectPathAction,
    ): RedirectResponse {
        $data = $request->validated();

        $user = $registerUserAction->handle($data);

        Auth::login($user);
        $request->session()->regenerate();

        $redirectTo = $resolveAuthRedirectPathAction->handle(
            redirectTo: $data['redirect_to'] ?? null,
            fallback: route('experts.index'),
        );

        $request->session()->put('url.intended', $redirectTo);

        return redirect()->route('verification.notice');
    }
}
