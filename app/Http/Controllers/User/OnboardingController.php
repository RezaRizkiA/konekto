<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateInterestsRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    /**
     * Show the appropriate onboarding step.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        // If onboarding completed, redirect to dashboard
        if ($user->onboarding_completed) {
            return redirect()->route('user.dashboard');
        }

        // Determine current step based on user data
        $step = $this->determineStep($user);

        return match ($step) {
            1 => $this->showProfileStep($user),
            2 => $this->showInterestsStep(),
            3 => $this->showCompleteStep(),
            default => $this->showProfileStep($user),
        };
    }

    /**
     * Determine which step user is on based on their data.
     */
    private function determineStep($user): int
    {
        // Step 1: Profile (phone, timezone, avatar)
        if (empty($user->phone) || empty($user->timezone)) {
            return 1;
        }

        // Step 2: Interests
        if (empty($user->interests)) {
            return 2;
        }

        // Step 3: Complete
        return 3;
    }

    /**
     * Show Step 1: Profile.
     */
    private function showProfileStep($user): Response
    {
        return Inertia::render('User/Onboarding/Profile', [
            'user' => [
                'phone' => $user->phone,
                'timezone' => $user->timezone ?? 'Asia/Jakarta',
                'avatar' => $user->avatar,
            ],
            'timezones' => $this->getTimezones(),
        ]);
    }

    /**
     * Show Step 2: Interests.
     */
    private function showInterestsStep(): Response
    {
        $categories = Category::select('id', 'name', 'icon')
            ->active()
            ->ordered()
            ->get();

        return Inertia::render('User/Onboarding/Interests', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show Step 3: Complete.
     */
    private function showCompleteStep(): Response
    {
        return Inertia::render('User/Onboarding/Complete');
    }

    /**
     * Update profile (Step 1).
     */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        return redirect()->route('onboarding.show');
    }

    /**
     * Update interests (Step 2).
     */
    public function updateInterests(UpdateInterestsRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'interests' => $request->validated()['category_ids'],
        ]);

        return redirect()->route('onboarding.show');
    }

    /**
     * Complete onboarding (Step 3).
     */
    public function complete(Request $request): RedirectResponse
    {
        $request->user()->update([
            'onboarding_completed' => true,
        ]);

        return redirect()->route('user.dashboard');
    }

    /**
     * Get list of common timezones.
     */
    private function getTimezones(): array
    {
        return [
            'Asia/Jakarta' => 'WIB - Jakarta (GMT+7)',
            'Asia/Makassar' => 'WITA - Makassar (GMT+8)',
            'Asia/Jayapura' => 'WIT - Jayapura (GMT+9)',
            'Asia/Singapore' => 'Singapore (GMT+8)',
            'Asia/Kuala_Lumpur' => 'Kuala Lumpur (GMT+8)',
            'Asia/Bangkok' => 'Bangkok (GMT+7)',
            'Asia/Tokyo' => 'Tokyo (GMT+9)',
            'Asia/Seoul' => 'Seoul (GMT+9)',
            'Australia/Sydney' => 'Sydney (GMT+10/11)',
            'Europe/London' => 'London (GMT+0/1)',
            'America/New_York' => 'New York (GMT-5/-4)',
            'America/Los_Angeles' => 'Los Angeles (GMT-8/-7)',
        ];
    }
}
