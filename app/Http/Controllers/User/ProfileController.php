<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Actions\Profile\UpdateAvatarAction;
use App\Actions\Profile\UpdateBasicProfileInfoAction;
use App\Actions\Profile\UpdatePasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\User\UpdateUserProfileRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    /**
     * Display the user's profile edit form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('User/Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name,
                'username' => $user?->username,
                'email' => $user?->email,
                'phone' => $user?->phone,
                'gender' => $user?->gender,
                'address' => $user?->address,
                'timezone' => $user?->timezone ?? 'Asia/Jakarta',
                'avatar_url' => $user?->avatar ? "/storage/{$user->avatar}" : null,
                'roles' => $user?->getRoleNames(),
            ],
        ]);
    }

    /**
     * Update the user's full profile information (single atomic update).
     */
    public function update(
        UpdateUserProfileRequest $request,
        UpdateBasicProfileInfoAction $basicAction,
        UpdateAvatarAction $avatarAction
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        // Update basic profile info
        $basicAction->handle($user, $request->safe()->only([
            'name', 'email', 'phone',
        ]));

        // Update avatar if provided
        if ($request->hasFile('avatar')) {
            /** @var UploadedFile $avatarFile */
            $avatarFile = $request->file('avatar');
            $avatarAction->handle($user, $avatarFile);
        }

        return Redirect::back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(
        UpdatePasswordRequest $request,
        UpdatePasswordAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $request->validated('password'));

        return Redirect::back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user?->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
