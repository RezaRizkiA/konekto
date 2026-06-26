<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\CreateExpertAccountAction;
use App\Actions\Auth\RegisterExpert;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateExpertAccountRequest;
use App\Http\Requests\Auth\RegisterExpertRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ExpertRegisterController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/RegisterExpert');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @var User
     */
    public function store(
        CreateExpertAccountRequest $request,
        CreateExpertAccountAction $action,
    ): RedirectResponse {
        $user = $action->handle($request->validated());
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('expert.onboarding.verify_email');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit()
    {
        $user = Auth::user();
        if ($user->onboarding_completed) {
            return redirect()->route('expert.onboarding.pending');
        }

        return Inertia::render('Auth/RegisterExpert', [
            'step' => 2,
            'categories' => Category::with('subCategories.skills')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        RegisterExpertRequest $request,
        RegisterExpert $action,
    ) {
        $user = Auth::user();
        $validated = $request->validated();
        $action->execute($validated, $user);

        return redirect()->route('expert.onboarding.pending');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function rejected()
    {
        dd('Halaman Rejected');
    }
}
