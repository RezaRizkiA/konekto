<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertConsultationPackagesAction;
use App\Http\Controllers\Controller;
use App\Models\ConsultationPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class ConsultationPackageController extends Controller
{
    public function __construct(
        private readonly GetExpertConsultationPackagesAction $getExpertConsultationPackages,
    ) {}

    /**
     * Display the expert's consultation packages.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert()->firstOrFail();

        return Inertia::render('Experts/Packages/Index', [
            'packages' => $this->getExpertConsultationPackages->handle($expert),
        ]);
    }

    /**
     * Store a new consultation package.
     */
    public function store(Request $request): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();

        if (! $request->has('tier') && $request->has('difficulty_level')) {
            $request->merge(['tier' => $request->input('difficulty_level')]);
        }
        if (! $request->has('tier') && $request->has('key')) {
            $request->merge(['tier' => $request->input('key')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'tier' => [
                'required',
                'string',
                'in:basic,standard,advanced,custom',
                Rule::unique('consultation_packages', 'tier')
                    ->where('expert_id', $expert->id)
                    ->whereNull('deleted_at'),
            ],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15'],
            'price' => ['required', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],
            'revisions_count' => ['nullable', 'integer', 'min:0'],
            'deliverables' => ['nullable', 'array'],
            'deliverables.*' => ['string', 'max:255'],
            'follow_up_days' => ['nullable', 'integer', 'min:0'],
            'is_popular' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        $validated['duration_minutes'] = $validated['duration_minutes'] ?? 60;

        $expert->consultationPackages()->create($validated);

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil dibuat.');
    }

    /**
     * Update an existing consultation package.
     */
    public function update(Request $request, ConsultationPackage $package): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();
        abort_unless($package->expert_id === $expert->id, 403);

        if (! $request->has('tier') && $request->has('difficulty_level')) {
            $request->merge(['tier' => $request->input('difficulty_level')]);
        }
        if (! $request->has('tier') && $request->has('key')) {
            $request->merge(['tier' => $request->input('key')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'tier' => [
                'required',
                'string',
                'in:basic,standard,advanced,custom',
                Rule::unique('consultation_packages', 'tier')
                    ->ignore($package->id)
                    ->where('expert_id', $expert->id)
                    ->whereNull('deleted_at'),
            ],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15'],
            'price' => ['required', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:255'],
            'revisions_count' => ['nullable', 'integer', 'min:0'],
            'deliverables' => ['nullable', 'array'],
            'deliverables.*' => ['string', 'max:255'],
            'follow_up_days' => ['nullable', 'integer', 'min:0'],
            'is_popular' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        $validated['duration_minutes'] = $validated['duration_minutes'] ?? ($package->duration_minutes ?? 60);

        $package->update($validated);

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil diperbarui.');
    }

    /**
     * Toggle active/inactive status of a consultation package.
     */
    public function toggleActive(Request $request, ConsultationPackage $package): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();
        abort_unless($package->expert_id === $expert->id, 403);

        $package->update(['is_active' => ! $package->is_active]);

        $status = $package->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('expert.packages.index')
            ->with('success', "Paket layanan berhasil {$status}.");
    }

    /**
     * Delete a consultation package.
     */
    public function destroy(Request $request, ConsultationPackage $package): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();
        abort_unless($package->expert_id === $expert->id, 403);

        $package->delete();

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil dihapus.');
    }
}
