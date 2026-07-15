<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertConsultationPackagesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\StoreConsultationPackageRequest;
use App\Http\Requests\Expert\UpdateConsultationPackageRequest;
use App\Http\Requests\Expert\ManageConsultationPackageRequest;
use App\Models\ConsultationPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $subcategories = $expert->skills()
            ->with('subCategory')
            ->get()
            ->map(fn ($skill) => $skill->subCategory)
            ->filter(fn ($subCategory) => $subCategory !== null && $subCategory->is_active)
            ->unique('id')
            ->values();

        return Inertia::render('Experts/Packages/Index', [
            'packages' => $this->getExpertConsultationPackages->handle($expert),
            'subcategories' => $subcategories,
        ]);
    }

    /**
     * Store a new consultation package.
     */
    public function store(StoreConsultationPackageRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();

        $expert->consultationPackages()->create($request->validated());

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil dibuat.');
    }

    /**
     * Update an existing consultation package.
     */
    public function update(UpdateConsultationPackageRequest $request, ConsultationPackage $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil diperbarui.');
    }

    /**
     * Toggle active/inactive status of a consultation package.
     */
    public function toggleActive(ManageConsultationPackageRequest $request, ConsultationPackage $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        $status = $package->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('expert.packages.index')
            ->with('success', "Paket layanan berhasil {$status}.");
    }

    /**
     * Delete a consultation package.
     */
    public function destroy(ManageConsultationPackageRequest $request, ConsultationPackage $package): RedirectResponse
    {
        $package->delete();

        return redirect()
            ->route('expert.packages.index')
            ->with('success', 'Paket layanan berhasil dihapus.');
    }
}
