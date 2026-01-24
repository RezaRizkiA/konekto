<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Protected routes for admin panel. All routes use auth, verified,
| and role:admin middleware.
|
*/

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Users Management (placeholder)
    Route::get('/users', fn() => inertia('Admin/Users/Index'))->name('users.index');

    // Clients Management (placeholder)
    Route::get('/clients', fn() => inertia('Admin/Clients/Index'))->name('clients.index');

    // Experts Management (placeholder)
    Route::get('/experts', fn() => inertia('Admin/Experts/Index'))->name('experts.index');

    // Categories Management (placeholder)
    Route::get('/categories', fn() => inertia('Admin/Categories/Index'))->name('categories.index');

    // Appointments Management (placeholder)
    Route::get('/appointments', fn() => inertia('Admin/Appointments/Index'))->name('appointments.index');

    // Transactions Management (placeholder)
    Route::get('/transactions', fn() => inertia('Admin/Transactions/Index'))->name('transactions.index');

    // Settings (placeholder)
    Route::get('/settings', fn() => inertia('Admin/Settings/Index'))->name('settings.index');
});
