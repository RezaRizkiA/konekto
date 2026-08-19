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
            ->back(fallback: route('expert.packages.index'))
            ->with('success', 'Paket layanan berhasil dibuat.');
    }

    /**
     * Update an existing consultation package.
     */
    public function update(UpdateConsultationPackageRequest $request, ConsultationPackage $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()
            ->back(fallback: route('expert.packages.index'))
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
            ->back(fallback: route('expert.packages.index'))
            ->with('success', "Paket layanan berhasil {$status}.");
    }

    /**
     * Delete a consultation package.
     */
    public function destroy(ManageConsultationPackageRequest $request, ConsultationPackage $package): RedirectResponse
    {
        $package->delete();

        return redirect()
            ->back(fallback: route('expert.packages.index'))
            ->with('success', 'Paket layanan berhasil dihapus.');
    }

    /**
     * Perform bulk action on consultation packages.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:consultation_packages,id'],
            'action' => ['required', 'string', 'in:activate,deactivate,delete'],
        ]);

        $expert = $request->user()->expert()->firstOrFail();
        $ids = $request->input('ids');
        $action = $request->input('action');

        $packages = $expert->consultationPackages()->whereIn('id', $ids);

        switch ($action) {
            case 'activate':
                $packages->update(['is_active' => true]);
                $message = 'Paket layanan terpilih berhasil diaktifkan.';
                break;
            case 'deactivate':
                $packages->update(['is_active' => false]);
                $message = 'Paket layanan terpilih berhasil dinonaktifkan.';
                break;
            case 'delete':
                // Since delete is a physical delete, let's execute delete
                $packages->delete();
                $message = 'Paket layanan terpilih berhasil dihapus.';
                break;
            default:
                $message = 'Aksi tidak valid.';
        }

        return redirect()
            ->route('expert.packages.index')
            ->with('success', $message);
    }
}
