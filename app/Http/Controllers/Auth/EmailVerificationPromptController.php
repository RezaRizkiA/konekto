<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    public function __construct(
        private readonly ResolveAuthRedirectPathAction $resolveAuthRedirectPath
    ) {}

    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        $user = $request->user();

        if ($user->hasRole('expert')) {
            if (! $user->hasVerifiedEmail()) {
                return redirect()->route('expert.onboarding.verify_email');
            }

            return redirect()->route('expert.onboarding');
        }

        if ($user->hasVerifiedEmail()) {
            $redirectPath = $this->resolveAuthRedirectPath->handle('/', route('user.dashboard'));

            return redirect()->intended($redirectPath);
        }

        return Inertia::render('Auth/VerifyEmail', [
            'email' => $user->email,
            'status' => session('status'),
        ]);
    }
}
