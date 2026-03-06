<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterClient;
use App\Actions\Auth\RegisterExpert;
use App\Actions\Auth\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterClientRequest;
use App\Http\Requests\Auth\RegisterExpertRequest;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration type selection page.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Display the user registration form.
     */
    public function createUser(): Response
    {
        return Inertia::render('Auth/RegisterUser');
    }

    /**
     * Display the client registration form.
     */
    public function createClient(): Response
    {
        $categories = Category::with('subCategories.skills')
            ->active()
            ->ordered()
            ->get();

        return Inertia::render('Auth/RegisterClient', [
            'categories' => $categories,
        ]);
    }

    /**
     * Display the expert registration form.
     */
    public function createExpert(): Response
    {
        $categories = Category::with('subCategories.skills')
            ->active()
            ->ordered()
            ->get();

        return Inertia::render('Auth/RegisterExpert', [
            'categories' => $categories,
        ]);
    }

    /**
     * Handle user registration.
     */
    public function storeUser(RegisterUserRequest $request, RegisterUser $action): RedirectResponse
    {
        $user = $action->execute($request->validated());

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    /**
     * Handle client registration.
     */
    public function storeClient(RegisterClientRequest $request, RegisterClient $action): RedirectResponse
    {
        $user = $action->execute($request->validated());

        Auth::login($user);

        return redirect()->route('client.dashboard');
    }

    /**
     * Handle expert registration.
     */
    public function storeExpert(RegisterExpertRequest $request, RegisterExpert $action): RedirectResponse
    {
        $user = $action->execute($request->validated());

        Auth::login($user);

        return redirect()->route('expert.onboarding.pending');
    }
}
