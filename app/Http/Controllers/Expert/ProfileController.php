<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the expert profile edit form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $expert = $user->expert;

        return Inertia::render('Expert/Profile/Edit', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar ? "/storage/{$user->avatar}" : null,
            ],
            'expert' => [
                'bio' => $expert->bio,
                'hourly_rate' => $expert->hourly_rate,
                'experience_years' => $expert->experience_years,
                'education' => $expert->education,
                'certifications' => $expert->certifications,
                'portfolio_url' => $expert->portfolio_url,
                'linkedin_url' => $expert->linkedin_url,
                'availability_status' => $expert->availability_status,
            ],
            'skills' => Skill::orderBy('name')->get(['id', 'name']),
            'selectedSkills' => $expert->skills->pluck('id')->toArray(),
        ]);
    }

    /**
     * Update the expert's basic info.
     */
    public function updateBasicInfo(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return redirect()
            ->route('expert.profile.edit')
            ->with('success', 'Informasi dasar berhasil diperbarui.');
    }

    /**
     * Update the expert's avatar.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'avatar' => ['required', File::image()->max(2048)],
        ]);

        // Delete old avatar
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Store new avatar
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        return redirect()
            ->route('expert.profile.edit')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Update the expert's professional info.
     */
    public function updateProfessional(Request $request): RedirectResponse
    {
        $user = $request->user();
        $expert = $user->expert;

        $validated = $request->validate([
            'bio' => ['required', 'string', 'min:100', 'max:2000'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'education' => ['nullable', 'string', 'max:500'],
            'certifications' => ['nullable', 'string', 'max:500'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
        ]);

        $expert->update($validated);

        return redirect()
            ->route('expert.profile.edit')
            ->with('success', 'Informasi profesional berhasil diperbarui.');
    }

    /**
     * Update the expert's skills and pricing.
     */
    public function updateSkills(Request $request): RedirectResponse
    {
        $user = $request->user();
        $expert = $user->expert;

        $validated = $request->validate([
            'skill_ids' => ['required', 'array', 'min:1', 'max:10'],
            'skill_ids.*' => ['exists:skills,id'],
            'hourly_rate' => ['required', 'numeric', 'min:50000', 'max:5000000'],
        ]);

        $expert->skills()->sync($validated['skill_ids']);
        $expert->update(['hourly_rate' => $validated['hourly_rate']]);

        return redirect()
            ->route('expert.profile.edit')
            ->with('success', 'Keahlian dan tarif berhasil diperbarui.');
    }

    /**
     * Update the expert's availability status.
     */
    public function updateAvailability(Request $request): RedirectResponse
    {
        $user = $request->user();
        $expert = $user->expert;

        $validated = $request->validate([
            'availability_status' => ['required', 'in:available,busy,unavailable'],
        ]);

        $expert->update($validated);

        return redirect()
            ->route('expert.profile.edit')
            ->with('success', 'Status ketersediaan berhasil diperbarui.');
    }
}
