<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertAvailabilityAction;
use App\Actions\Experts\UpdateAvailabilityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\UpdateAvailabilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AvailabilityController extends Controller
{
    public function __construct(
        private readonly GetExpertAvailabilityAction $getExpertAvailability,
        private readonly UpdateAvailabilityAction $updateAvailability,
    ) {}

    /**
     * Display the expert's availability schedule.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert()->firstOrFail();

        return Inertia::render('Experts/Availability/Index', [
            'availability' => $this->getExpertAvailability->handle($expert),
        ]);
    }

    /**
     * Update the expert's availability schedule.
     */
    public function update(UpdateAvailabilityRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();

        $this->updateAvailability->handle($request->validated(), $expert);

        return redirect()
            ->route('expert.availability.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }
}
