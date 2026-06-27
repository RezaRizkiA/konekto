<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Experts\GetExpertSkillsAction;
use App\Actions\Experts\UpdateSkillsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expert\UpdateExpertSkillsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SkillController extends Controller
{
    public function __construct(
        private readonly GetExpertSkillsAction $getExpertSkills,
        private readonly UpdateSkillsAction $updateSkills,
    ) {}

    /**
     * Display the expert's skills management page.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert()->firstOrFail();

        $data = $this->getExpertSkills->handle($expert);

        return Inertia::render('Experts/Skills/Index', [
            'categories'         => $data['categories'],
            'selected_skill_ids' => $data['selected_skill_ids'],
        ]);
    }

    /**
     * Update the expert's skills.
     */
    public function update(UpdateExpertSkillsRequest $request): RedirectResponse
    {
        $expert = $request->user()->expert()->firstOrFail();

        $this->updateSkills->handle($request->validated(), $expert);

        return redirect()
            ->route('expert.skills.index')
            ->with('success', 'Keahlian berhasil diperbarui.');
    }
}
