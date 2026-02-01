<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\BookingController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\ExpertController;
use App\Http\Controllers\User\OnboardingController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->middleware('guest')->name('welcome');

// Public expert listing
Route::get('/experts', [ExpertController::class, 'index'])->name('experts.index');
Route::get('/experts/{slug}', [ExpertController::class, 'show'])->name('experts.show');

// Legacy dashboard route - redirects based on role
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('user')) {
        return redirect()->route('user.dashboard');
    } elseif ($user->hasRole('client_owner')) {
        return redirect()->route('client.dashboard');
    } elseif ($user->hasRole('expert')) {
        return redirect()->route('expert.dashboard');
    }

    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| User Routes (Regular Users)
|--------------------------------------------------------------------------
*/
// Onboarding (before dashboard access)
Route::middleware(['auth', 'verified'])->prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/', [OnboardingController::class, 'show'])->name('show');
    Route::post('/profile', [OnboardingController::class, 'updateProfile'])->name('profile');
    Route::post('/interests', [OnboardingController::class, 'updateInterests'])->name('interests');
    Route::post('/complete', [OnboardingController::class, 'complete'])->name('complete');
});

// User Dashboard (requires completed onboarding, role:user only)
Route::middleware(['auth', 'verified', 'role:user', 'onboarding'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Expert Profile & Booking (no onboarding middleware - redirect to onboarding handled by frontend)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
});

/*
|--------------------------------------------------------------------------
| Client Routes (placeholder)
|--------------------------------------------------------------------------
| Note: Email verification not required, but show warning in dashboard
*/
Route::middleware(['auth', 'role:client_owner'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', fn () => Inertia::render('Client/Dashboard'))->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Expert Routes
|--------------------------------------------------------------------------
*/
// Expert Onboarding (before dashboard access)
Route::middleware(['auth', 'role:expert'])->prefix('expert')->name('expert.')->group(function () {
    Route::get('/onboarding', [App\Http\Controllers\Expert\ExpertOnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding/professional-info', [App\Http\Controllers\Expert\ExpertOnboardingController::class, 'updateProfessionalInfo'])->name('onboarding.professional-info');
    Route::post('/onboarding/skills-pricing', [App\Http\Controllers\Expert\ExpertOnboardingController::class, 'updateSkillsPricing'])->name('onboarding.skills-pricing');
    Route::post('/onboarding/availability', [App\Http\Controllers\Expert\ExpertOnboardingController::class, 'updateAvailability'])->name('onboarding.availability');
});

// Expert Dashboard (requires completed onboarding + verified)
Route::middleware(['auth', 'role:expert', 'expert.onboarding'])->prefix('expert')->name('expert.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Expert\DashboardController::class, 'index'])->name('dashboard');

    // Availability Management
    Route::get('/availability', [App\Http\Controllers\Expert\AvailabilityController::class, 'index'])->name('availability.index');
    Route::put('/availability', [App\Http\Controllers\Expert\AvailabilityController::class, 'update'])->name('availability.update');

    // Reviews
    Route::get('/reviews', [App\Http\Controllers\Expert\ReviewController::class, 'index'])->name('reviews.index');

    // Bank Accounts
    Route::get('/bank-accounts', [App\Http\Controllers\Expert\BankAccountController::class, 'index'])->name('bank-accounts.index');
    Route::post('/bank-accounts', [App\Http\Controllers\Expert\BankAccountController::class, 'store'])->name('bank-accounts.store');
    Route::put('/bank-accounts/{bankAccount}/primary', [App\Http\Controllers\Expert\BankAccountController::class, 'setPrimary'])->name('bank-accounts.set-primary');
    Route::delete('/bank-accounts/{bankAccount}', [App\Http\Controllers\Expert\BankAccountController::class, 'destroy'])->name('bank-accounts.destroy');

    // Payouts
    Route::get('/payouts', [App\Http\Controllers\Expert\PayoutController::class, 'index'])->name('payouts.index');

    // Profile
    Route::get('/profile', [App\Http\Controllers\Expert\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/basic', [App\Http\Controllers\Expert\ProfileController::class, 'updateBasicInfo'])->name('profile.update-basic');
    Route::post('/profile/avatar', [App\Http\Controllers\Expert\ProfileController::class, 'updateAvatar'])->name('profile.update-avatar');
    Route::put('/profile/professional', [App\Http\Controllers\Expert\ProfileController::class, 'updateProfessional'])->name('profile.update-professional');
    Route::put('/profile/skills', [App\Http\Controllers\Expert\ProfileController::class, 'updateSkills'])->name('profile.update-skills');
    Route::put('/profile/availability', [App\Http\Controllers\Expert\ProfileController::class, 'updateAvailability'])->name('profile.update-availability');
});

require __DIR__.'/auth.php';
