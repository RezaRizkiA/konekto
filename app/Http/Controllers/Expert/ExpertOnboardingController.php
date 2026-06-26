<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\Onboarding\ResolveOnboardingStepAction;
use App\Actions\Experts\Onboarding\SaveAvailabilityAction;
use App\Actions\Experts\Onboarding\SavePackagesAction;
use App\Actions\Experts\Onboarding\SaveProfileAction;
use App\Actions\Experts\Onboarding\SaveSkillsAction;
use App\Actions\Experts\Onboarding\SubmitApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\Onboarding\SaveAvailabilityRequest;
use App\Http\Requests\Expert\Onboarding\SavePackagesRequest;
use App\Http\Requests\Expert\Onboarding\SaveProfileRequest;
use App\Http\Requests\Expert\Onboarding\SaveSkillsRequest;
use App\Http\Requests\Expert\Onboarding\SubmitApplicationRequest;
use App\Models\Category;
use App\Models\ExpertAvailability;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class ExpertOnboardingController extends Controller
{
    private const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function __construct(
        private readonly ResolveOnboardingStepAction $resolveStep,
        private readonly SaveProfileAction $saveProfile,
        private readonly SaveSkillsAction $saveSkills,
        private readonly SaveAvailabilityAction $saveAvailability,
        private readonly SavePackagesAction $savePackages,
        private readonly SubmitApplicationAction $submitApplication,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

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
        $user   = $request->user();
        $expert = $user->expert;

        $categories  = Category::with('subCategories.skills')->get();
        $selectedIds = $expert
            ? $expert->skills()->pluck('skills.id')->toArray()
            : [];

        return Inertia::render('Experts/Onboarding/Skills', [
            'categories'        => $categories,
            'selected_skill_ids' => $selectedIds,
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
        $user   = $request->user();
        $expert = $user->expert;

        return Inertia::render('Experts/Onboarding/Availability', [
            'availability' => $this->buildAvailabilityArray($expert?->id),
        ]);
    }

    public function saveAvailability(SaveAvailabilityRequest $request): RedirectResponse
    {
        $this->saveAvailability->handle($request->validated(), $request->user());

        return redirect()
            ->route('expert.onboarding.packages')
            ->with('success', 'Jadwal berhasil disimpan.');
    }

    public function showPackages(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

        $packageDefaults = [
            'basic' => [
                'key'        => 'basic',
                'name'       => 'Basic Review',
                'subtitle'   => 'Untuk masalah ringan / pertanyaan spesifik',
                'sort_order' => 1,
            ],
            'standard' => [
                'key'        => 'standard',
                'name'       => 'Standard Strategy',
                'subtitle'   => 'Untuk masalah sedang / butuh analisis',
                'sort_order' => 2,
            ],
            'advanced' => [
                'key'        => 'advanced',
                'name'       => 'Advanced Solution',
                'subtitle'   => 'Untuk masalah kompleks / butuh arahan mendalam',
                'sort_order' => 3,
            ],
        ];

        $existingPackages = $expert
            ? $expert->consultationPackages()->get()->keyBy('key')
            : collect();

        $packages = collect($packageDefaults)
            ->map(function (array $default) use ($existingPackages): array {
                $existing = $existingPackages->get($default['key']);

                return [
                    'key'        => $default['key'],
                    'name'       => $default['name'],
                    'subtitle'   => $default['subtitle'],
                    'sort_order' => $default['sort_order'],
                    'is_active'  => $existing !== null,
                    'price'      => $existing !== null ? (float) $existing->price : null,
                    'features'   => $existing !== null ? ($existing->features ?? []) : [],
                ];
            })
            ->values()
            ->toArray();

        return Inertia::render('Experts/Onboarding/Packages', [
            'progress' => $this->resolveProgress($user),
            'packages' => $packages,
        ]);
    }

    public function savePackages(SavePackagesRequest $request): RedirectResponse
    {
        $this->savePackages->handle($request->validated(), $request->user());

        return redirect()
            ->route('expert.onboarding.review')
            ->with('success', 'Paket konsultasi berhasil disimpan.');
    }

    public function showReview(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

        return Inertia::render('Experts/Onboarding/Review', [
            'expert'           => [
                'email'                 => $user->email,
                'education'             => $expert?->education,
                'certifications'        => $expert?->certifications ?? [],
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

    public function pending(Request $request): Response
    {
        $user   = $request->user();
        $expert = $user->expert;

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
            'packages_set'      => ($expert?->consultationPackages()->count() ?? 0) > 0,
        ];
    }

    private function buildAvailabilityArray(?int $expertId): array
    {
        $existingAvailability = $expertId !== null
            ? ExpertAvailability::where('expert_id', $expertId)
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week')
            : collect();

        return collect(self::DAYS)
            ->map(function (string $dayName, int $dayOfWeek) use ($existingAvailability): array {
                $existing = $existingAvailability->get($dayOfWeek);

                return [
                    'day_of_week' => $dayOfWeek,
                    'day_name'    => $dayName,
                    'is_available' => $existing?->is_available ?? false,
                    'start_time'  => $existing?->start_time
                        ? Carbon::parse($existing->start_time)->format('H:i')
                        : '09:00',
                    'end_time'    => $existing?->end_time
                        ? Carbon::parse($existing->end_time)->format('H:i')
                        : '17:00',
                ];
            })
            ->values()
            ->toArray();
    }
}
