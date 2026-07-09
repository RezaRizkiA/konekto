<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Profile\UpdateAvatarAction;
use App\Actions\Profile\UpdateBasicProfileInfoAction;
use App\Actions\Profile\UpdatePasswordAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\User\UpdateUserProfileRequest;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    /**
     * Display the expert's profile edit form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Experts/Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name,
                'username' => $user?->username,
                'email' => $user?->email,
                'phone' => $user?->phone,
                'avatar_url' => $user?->avatar ? "/storage/{$user->avatar}" : null,
                'roles' => $user?->getRoleNames(),
            ],
        ]);
    }

    /**
     * Display the expert's professional profile form.
     */
    public function professional(Request $request): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $user->load('expert');
        }

        return Inertia::render('Experts/Profile/Professional', [
            'expert' => $user?->expert ? [
                'slug' => $user->expert->slug,
                'profession' => $user->expert->profession,
                'linkedin_url' => $user->expert->linkedin_url,
                'portfolio_url' => $user->expert->portfolio_url,
                'years_of_experience' => $user->expert->years_of_experience,
                'bio' => $user->expert->bio,
                'education' => $user->expert->education,
                'certifications' => $user->expert->certifications ?? [],
                'languages' => $user->expert->languages ?? [],
            ] : null,
        ]);
    }

    /**
     * Display the expert's security settings form.
     */
    public function security(Request $request): Response
    {
        return Inertia::render('Experts/Profile/Security');
    }

    /**
     * Check slug availability and generate suggestions if taken.
     */
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = trim((string) $request->query('slug', ''));
        $user = $request->user();

        if ($slug === '') {
            return response()->json([
                'available' => false,
                'message' => 'Slug tidak boleh kosong.',
                'suggestions' => [],
            ]);
        }

        // Format check: lowercase letters, numbers, hyphens only
        if (! preg_match('/^[a-z0-9-]+$/', $slug)) {
            return response()->json([
                'available' => false,
                'message' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
                'suggestions' => [],
            ]);
        }

        if (strlen($slug) < 3 || strlen($slug) > 60) {
            return response()->json([
                'available' => false,
                'message' => 'Panjang slug harus antara 3 hingga 60 karakter.',
                'suggestions' => [],
            ]);
        }

        $expert = $user?->expert;
        $exists = Expert::query()
            ->where('slug', $slug)
            ->when($expert !== null, function ($query) use ($expert) {
                $query->where('id', '!=', $expert->id);
            })
            ->exists();

        if (! $exists) {
            return response()->json([
                'available' => true,
                'slug' => $slug,
                'message' => 'Available',
                'suggestions' => [],
            ]);
        }

        // Generate suggestions if taken
        $base = Str::slug($slug);
        if (empty($base)) {
            $base = 'expert';
        }

        $suffixes = ['id', 'pro', 'official', '88', 'expert', 'consultant', (string) rand(10, 99)];
        $suggestions = [];

        foreach ($suffixes as $suffix) {
            $candidate = Str::limit("{$base}-{$suffix}", 60, '');
            $candidateExists = Expert::query()
                ->where('slug', $candidate)
                ->when($expert !== null, function ($query) use ($expert) {
                    $query->where('id', '!=', $expert->id);
                })
                ->exists();

            if (! $candidateExists && ! in_array($candidate, $suggestions, true)) {
                $suggestions[] = $candidate;
            }
            if (count($suggestions) >= 3) {
                break;
            }
        }

        return response()->json([
            'available' => false,
            'slug' => $slug,
            'message' => 'Already taken',
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Update the expert user's basic profile information.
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

        return Redirect::back()->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Update the expert user's password.
     */
    public function updatePassword(
        UpdatePasswordRequest $request,
        UpdatePasswordAction $action
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $request->string('password')->value());

        return Redirect::back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Delete the expert user's account.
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
