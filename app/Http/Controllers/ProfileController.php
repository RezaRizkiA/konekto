<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Profile\UpdateAvatarAction;
use App\Actions\Profile\UpdateBasicProfileInfoAction;
use App\Actions\Profile\UpdatePasswordAction;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateBasicProfileRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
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
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user !== null && ($user->hasRole('user') || $user->hasRole('client_owner') || $user->hasRole('employee'))) {
            return redirect()->route('user.profile.edit');
        }

        if ($user !== null && $user->hasRole('expert')) {
            $user->load('expert');
        }

        $component = match (true) {
            $user?->hasRole('expert') => 'Experts/Profile/Edit',
            $user?->hasRole('admin') || $user?->hasRole('operations_admin') => 'Admin/Profile/Edit',
            default => 'User/Profile/Edit',
        };

        return Inertia::render($component, [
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
            'expert' => $user?->expert ? [
                'profession' => $user->expert->profession,
                'linkedin_url' => $user->expert->linkedin_url,
                'portfolio_url' => $user->expert->portfolio_url,
                'years_of_experience' => $user->expert->years_of_experience,
                'bio' => $user->expert->bio,
                'education' => $user->expert->education,
                'certifications' => $user->expert->certifications ?? [],
                'languages' => $user->expert->languages ?? [],
                'availability_status' => $user->expert->availability_status,
            ] : null,
        ]);
    }

    /**
     * Update the user's basic profile information.
     */
    public function updateBasic(
        UpdateBasicProfileRequest $request,
        UpdateBasicProfileInfoAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if ($user !== null && ($user->hasRole('user') || $user->hasRole('client_owner') || $user->hasRole('employee'))) {
            abort(403, 'Aksi tidak diizinkan untuk role ini. Harap gunakan endpoint profil khusus.');
        }

        $action->handle($user, $request->validated());

        return Redirect::back()->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Update the user's avatar image.
     */
    public function updateAvatar(
        UpdateAvatarRequest $request,
        UpdateAvatarAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if ($user !== null && ($user->hasRole('user') || $user->hasRole('client_owner') || $user->hasRole('employee'))) {
            abort(403, 'Aksi tidak diizinkan untuk role ini. Harap gunakan endpoint profil khusus.');
        }

        /** @var UploadedFile $avatarFile */
        $avatarFile = $request->file('avatar');
        $action->handle($user, $avatarFile);

        return Redirect::back()->with('success', 'Foto profil berhasil diperbarui.');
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

        if ($user !== null && ($user->hasRole('user') || $user->hasRole('client_owner') || $user->hasRole('employee'))) {
            abort(403, 'Aksi tidak diizinkan untuk role ini. Harap gunakan endpoint profil khusus.');
        }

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

        if ($user !== null && ($user->hasRole('user') || $user->hasRole('client_owner') || $user->hasRole('employee'))) {
            abort(403, 'Aksi tidak diizinkan untuk role ini. Harap gunakan endpoint profil khusus.');
        }

        Auth::logout();

        $user?->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
