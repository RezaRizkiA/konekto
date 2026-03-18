<?php

use App\Http\Controllers\Auth\ExpertRegisterController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\BookingController;
use App\Http\Controllers\User\ExpertController;
use App\Http\Controllers\User\OnboardingController;
use Illuminate\Foundation\Application;
use App\Http\Controllers\User\DashboardController as UserDashboard;
use App\Http\Controllers\Expert\ExpertOnboardingController;
use App\Http\Controllers\Expert\DashboardController as ExpertDashboard;
use App\Http\Controllers\Expert\AvailabilityController as ExpertAvailability;
use App\Http\Controllers\Expert\ReviewController as ExpertReview;
use App\Http\Controllers\Expert\BankAccountController as ExpertBankAccount;
use App\Http\Controllers\Expert\PayoutController as ExpertPayout;
use App\Http\Controllers\Expert\ProfileController as ExpertProfile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Landing/Welcome', [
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
    $user = Auth::user();

    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('user')) {
        return redirect()->route('user.dashboard');
    } elseif ($user->hasRole('client_owner')) {
        return redirect()->route('client.dashboard');
    } elseif ($user->hasRole('expert')) {
        $expert = $user->expert;
        if (!$expert->status === 'pending') {
            return redirect()->route('expert.onboarding.pending');
        }
        if ($expert->status === 'rejected') {
            return redirect()->route('expert.onboarding.pending');
        }

        return redirect()->route('expert.dashboard');
    }

    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth', 'verified')->group(function () {

    Route::get('/home', [DiscoverController::class, 'index'])->name('home');
    // Route::get('');
    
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
    Route::get('/dashboard', [UserDashboard::class, 'index'])->name('dashboard');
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
    Route::get('/dashboard', fn() => Inertia::render('Client/Dashboard'))->name('dashboard');
});



/*
|--------------------------------------------------------------------------
| Expert Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:expert'])->prefix('register')->name('register.')->group(function () {
    // Expert registration
    Route::get('/expert/onboarding', [ExpertRegisterController::class, 'edit'])
        ->name('expert.onboarding');
    Route::post('/expert/onboarding', [ExpertRegisterController::class, 'update'])
        ->name('expert.onboarding')
        ->middleware('throttle:5,1');
});

Route::middleware(['auth', 'role:expert'])->group(function () {
    Route::get('/expert/onboarding/pending', [ExpertOnboardingController::class, 'index'])
        ->name('expert.onboarding.pending');

    Route::get('/expert/onboarding/rejected', [ExpertRegisterController::class, 'rejected'])
        ->name('expert.onboarding.rejected');
});

// Expert Onboarding (before dashboard access)
Route::middleware(['auth', 'verified', 'role:expert', 'expert.approved'])->prefix('expert')->name('expert.')->group(function () {

    Route::get('/dashboard', [ExpertDashboard::class, 'index'])->name('dashboard');

    // Availability Management
    Route::get('/availability', [ExpertAvailability::class, 'index'])->name('availability.index');
    Route::put('/availability', [ExpertAvailability::class, 'update'])->name('availability.update');

    // Reviews
    Route::get('/reviews', [ExpertReview::class, 'index'])->name('reviews.index');

    // Bank Accounts
    Route::get('/bank-accounts', [ExpertBankAccount::class, 'index'])->name('bank-accounts.index');
    Route::post('/bank-accounts', [ExpertBankAccount::class, 'store'])->name('bank-accounts.store');
    Route::put('/bank-accounts/{bankAccount}/primary', [ExpertBankAccount::class, 'setPrimary'])->name('bank-accounts.set-primary');
    Route::delete('/bank-accounts/{bankAccount}', [ExpertBankAccount::class, 'destroy'])->name('bank-accounts.destroy');

    // Payouts
    Route::get('/payouts', [ExpertPayout::class, 'index'])->name('payouts.index');

    // Profile
    Route::get('/profile', [ExpertProfile::class, 'edit'])->name('profile.edit');
    Route::put('/profile/basic', [ExpertProfile::class, 'updateBasicInfo'])->name('profile.update-basic');
    Route::post('/profile/avatar', [ExpertProfile::class, 'updateAvatar'])->name('profile.update-avatar');
    Route::put('/profile/professional', [ExpertProfile::class, 'updateProfessional'])->name('profile.update-professional');
    Route::put('/profile/skills', [ExpertProfile::class, 'updateSkills'])->name('profile.update-skills');
    Route::put('/profile/availability', [ExpertProfile::class, 'updateAvailability'])->name('profile.update-availability');
});

// Expert Dashboard (requires completed onboarding + verified)

require __DIR__ . '/auth.php';
