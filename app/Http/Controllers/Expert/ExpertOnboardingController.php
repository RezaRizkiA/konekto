<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\UpdateAvailabilityRequest;
use App\Http\Requests\Expert\UpdateProfessionalInfoRequest;
use App\Http\Requests\Expert\UpdateSkillsPricingRequest;
use App\Models\Category;
use App\Models\ExpertAvailability;
use App\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpertOnboardingController extends Controller
{
    /**
     * Show the appropriate onboarding step.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $expert = $user->expert;

        if (!$expert) {
            return redirect()->route('login');
        }

        // If onboarding completed (has availability), check status
        if ($this->isOnboardingComplete($expert)) {
            if ($expert->status === 'pending') {
                return $this->showPendingVerification($expert);
            }
            return redirect()->route('expert.dashboard');
        }

        // Determine current step based on expert data
        $step = $this->determineStep($expert);

        return match ($step) {
            1 => $this->showProfessionalInfoStep($expert),
            2 => $this->showSkillsPricingStep($expert),
            3 => $this->showAvailabilityStep($expert),
            default => $this->showProfessionalInfoStep($expert),
        };
    }

    /**
     * Check if onboarding is complete.
     */
    private function isOnboardingComplete($expert): bool
    {
        return !empty($expert->bio)
            && !empty($expert->hourly_rate)
            && $expert->skills()->exists()
            && $expert->availability()->exists();
    }

    /**
     * Determine which step expert is on.
     */
    private function determineStep($expert): int
    {
        // Step 1: Professional Info
        if (empty($expert->bio) || empty($expert->years_of_experience)) {
            return 1;
        }

        // Step 2: Skills & Pricing
        if (!$expert->skills()->exists() || empty($expert->hourly_rate)) {
            return 2;
        }

        // Step 3: Availability
        if (!$expert->availability()->exists()) {
            return 3;
        }

        return 3;
    }

    /**
     * Show Step 1: Professional Info.
     */
    private function showProfessionalInfoStep($expert): Response
    {
        return Inertia::render('Expert/Onboarding/ProfessionalInfo', [
            'expert' => [
                'bio' => $expert->bio,
                'years_of_experience' => $expert->years_of_experience,
                'education' => $expert->education,
                'certifications' => $expert->certifications ?? [],
                'languages' => $expert->languages ?? ['Indonesia'],
            ],
        ]);
    }

    /**
     * Show Step 2: Skills & Pricing.
     */
    private function showSkillsPricingStep($expert): Response
    {
        $categories = Category::with(['subCategories.skills:id,name,sub_category_id'])
            ->active()
            ->ordered()
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'skills' => $category->subCategories->flatMap(function ($sub) {
                        return $sub->skills->map(fn($skill) => [
                            'id' => $skill->id,
                            'name' => $skill->name,
                        ]);
                    }),
                ];
            });

        return Inertia::render('Expert/Onboarding/SkillsPricing', [
            'categories' => $categories,
            'expert' => [
                'skill_ids' => $expert->skills->pluck('id')->toArray(),
                'hourly_rate' => $expert->hourly_rate,
            ],
        ]);
    }

    /**
     * Show Step 3: Availability.
     */
    private function showAvailabilityStep($expert): Response
    {
        $availability = $expert->availability()
            ->orderBy('day_of_week')
            ->get()
            ->map(fn($a) => [
                'day_of_week' => $a->day_of_week,
                'start_time' => $a->start_time?->format('H:i'),
                'end_time' => $a->end_time?->format('H:i'),
                'is_available' => $a->is_available,
            ]);

        return Inertia::render('Expert/Onboarding/Availability', [
            'availability' => $availability,
            'days' => [
                ['value' => 1, 'label' => 'Senin'],
                ['value' => 2, 'label' => 'Selasa'],
                ['value' => 3, 'label' => 'Rabu'],
                ['value' => 4, 'label' => 'Kamis'],
                ['value' => 5, 'label' => 'Jumat'],
                ['value' => 6, 'label' => 'Sabtu'],
                ['value' => 0, 'label' => 'Minggu'],
            ],
        ]);
    }

    /**
     * Show pending verification page.
     */
    public function showPendingVerification(Request $request)
    {
        $user = $request->user();

        if (!$user->expert) {
            return redirect()->route('login');
        }

        if ($user->expert->status === 'active') {
            return redirect()->route('expert.dashboard');
        }

        return Inertia::render('Expert/Onboarding/PendingVerification', []);
    }

    /**
     * Update professional info (Step 1).
     */
    public function updateProfessionalInfo(UpdateProfessionalInfoRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert;
        $expert->update($request->validated());

        return redirect()->route('expert.onboarding.show');
    }

    /**
     * Update skills and pricing (Step 2).
     */
    public function updateSkillsPricing(UpdateSkillsPricingRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert;
        $data = $request->validated();

        $expert->update([
            'hourly_rate' => $data['hourly_rate'],
        ]);

        $expert->skills()->sync($data['skill_ids']);

        return redirect()->route('expert.onboarding.show');
    }

    /**
     * Update availability (Step 3).
     */
    public function updateAvailability(UpdateAvailabilityRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert;
        $data = $request->validated();

        // Delete existing availability
        $expert->availability()->delete();

        // Create new availability records
        foreach ($data['availability'] as $slot) {
            if ($slot['is_available']) {
                ExpertAvailability::create([
                    'expert_id' => $expert->id,
                    'day_of_week' => $slot['day_of_week'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'is_available' => true,
                ]);
            }
        }

        return redirect()->route('expert.onboarding.show');
    }
}
