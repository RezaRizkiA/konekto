<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertAvailabilityAction;
use App\Actions\Experts\Onboarding\ResolveOnboardingStepAction;
use App\Actions\Experts\Onboarding\SaveProfileAction;
use App\Actions\Experts\Onboarding\SaveSkillsAction;
use App\Actions\Experts\Onboarding\SubmitApplicationAction;
use App\Actions\Experts\UpdateAvailabilityAction;
use App\Enums\ExpertStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\Onboarding\SaveAvailabilityRequest;
use App\Http\Requests\Expert\Onboarding\SaveProfileRequest;
use App\Http\Requests\Expert\Onboarding\SaveSkillsRequest;
use App\Http\Requests\Expert\Onboarding\SubmitApplicationRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class OnboardingController extends Controller
{
    public function __construct(
        private readonly ResolveOnboardingStepAction $resolveStep,
        private readonly SaveProfileAction $saveProfile,
        private readonly SaveSkillsAction $saveSkills,
        private readonly UpdateAvailabilityAction $updateAvailability,
        private readonly SubmitApplicationAction $submitApplication,
        private readonly GetExpertAvailabilityAction $getExpertAvailability,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('expert.onboarding.verify_email');
        }

        if ($user->onboarding_completed) {
            return redirect()->route('expert.onboarding.pending');
        }

        return redirect()->route($this->resolveStep->handle($user));
    }

    public function showProfile(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

        return Inertia::render('Experts/Onboarding/Profile', [
            'expert' => [
                'profession'          => $expert?->profession,
                'linkedin_url'        => $expert?->linkedin_url,
                'portfolio_url'       => $expert?->portfolio_url,
                'years_of_experience' => $expert?->years_of_experience,
                'bio'                 => $expert?->bio,
            ],
        ]);
    }

    public function saveProfile(SaveProfileRequest $request): RedirectResponse
    {
        $this->saveProfile->handle($request->validated(), $request->user());

        return redirect()
            ->route('expert.onboarding.skills');
    }

    public function showSkills(Request $request): Response
    {
        $categories = Category::with('subCategories.skills:id,sub_category_id,name,is_active')->get();
        // dump($categories);
        return Inertia::render('Experts/Onboarding/Skills', [
            'categories'        => $categories,
            'selected_skill_ids' => [],
        ]);
    }

    public function saveSkills(SaveSkillsRequest $request): RedirectResponse
    {
        $this->saveSkills->handle($request->validated(), $request->user());

        return redirect()
            ->route('expert.onboarding.availability');
    }

    public function showAvailability(Request $request): Response
    {
        $expert = $request->user()->expert()->firstOrFail();

        return Inertia::render('Experts/Onboarding/Availability', [
            'availability' => $this->getExpertAvailability->handle($expert),
        ]);
    }

    public function saveAvailability(SaveAvailabilityRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();

        $this->updateAvailability->handle($request->validated(), $expert);

        return redirect()
            ->route('expert.onboarding.packages')
            ->with('success', 'Jadwal berhasil disimpan.');
    }

    public function showPackages(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

        $subcategories = $expert
            ? $expert->skills()
                ->with('subCategory.category')
                ->get()
                ->map(fn ($skill) => $skill->subCategory)
                ->filter(fn ($subCategory) => $subCategory !== null && $subCategory->is_active)
                ->unique('id')
                ->values()
                ->map(fn ($sub) => [
                    'id'            => $sub->id,
                    'name'          => $sub->name,
                    'category_id'   => $sub->category_id,
                    'category_name' => $sub->category?->name,
                ])
                ->toArray()
            : [];

        $existingPackages = $expert
            ? $expert->consultationPackages()
                ->with('subCategory')
                ->get()
                ->map(fn ($pkg) => [
                    'id'               => $pkg->id,
                    'subcategory_id'   => $pkg->subcategory_id,
                    'name'             => $pkg->name,
                    'description'      => $pkg->description ?? '',
                    'price'            => (float) $pkg->price,
                    'is_active'        => (bool) $pkg->is_active,
                    'duration_minutes' => $pkg->duration_minutes ?? 60,
                ])
                ->toArray()
            : [];

        return Inertia::render('Experts/Onboarding/Packages', [
            'progress'      => $this->resolveProgress($user),
            'subcategories' => $subcategories,
            'packages'      => $existingPackages,
        ]);
    }

    public function showVerification(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

        return Inertia::render('Experts/Onboarding/Verification', [
            'expert'           => [
                'email'                 => $user->email,
                'education'             => $expert?->education ?? [],
                'certifications'        => $expert?->certifications ?? [],
                'work_experiences'      => $expert?->work_experiences ?? [],
                'languages'             => $expert?->languages ?? [],
                'verification_doc_name' => $expert?->verification_doc !== null
                    ? basename($expert->verification_doc)
                    : null,
            ],
            'is_email_verified' => $user->hasVerifiedEmail(),
        ]);
    }

    public function submit(SubmitApplicationRequest $request): RedirectResponse
    {
        if (!$request->user()->hasVerifiedEmail()) {
            return redirect()->route('expert.onboarding.verify_email');
        }

        try {
            $this->submitApplication->handle($request->user(), $request->validated());
        } catch (RuntimeException $e) {
            return redirect()->back()->withErrors(['submit' => $e->getMessage()]);
        }

        return redirect()->route('expert.onboarding.pending');
    }

    public function pending(Request $request): Response|RedirectResponse
    {
        $user   = $request->user();
        $expert = $user->expert;

        if ($expert?->status === ExpertStatus::Approved) {
            return redirect()->route('expert.dashboard');
        }

        return Inertia::render('Experts/Onboarding/Pending', [
            'name'   => $user->name,
            'email'  => $user->email,
            'status' => $expert?->status?->value ?? 'pending',
        ]);
    }

    public function verifyEmailNotice(Request $request): Response
    {
        return Inertia::render('Experts/Onboarding/VerifyEmail', [
            'email'  => $request->user()->email,
            'status' => session('status'),
        ]);
    }

    private function resolveProgress(User $user): array
    {
        $expert = $user->expert;

        return [
            'profile_complete'  => filled($expert?->profession) && filled($expert?->bio),
            'skills_complete'   => ($expert?->skills()->count() ?? 0) >= 1,
            'availability_set'  => ($expert?->availabilities()->count() ?? 0) > 0,
            'packages_set'      => ($expert?->consultationPackages()->active()->whereNotNull('subcategory_id')->count() ?? 0) > 0,
        ];
    }

}
