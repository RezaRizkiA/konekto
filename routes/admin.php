<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpertController;
use App\Http\Controllers\Admin\AppointmentWorkflowController;
use App\Http\Controllers\Admin\HelpChatbotCategoryController;
use App\Http\Controllers\Admin\HelpChatbotQuestionController;
use App\Http\Controllers\Admin\SupportQueueController;
use App\Http\Controllers\Admin\SupportCaseOperationsController;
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
    Route::get('/users', fn () => inertia('Admin/Users/Index'))->name('users.index');

    // Clients Management (placeholder)
    Route::get('/clients', fn () => inertia('Admin/Clients/Index'))->name('clients.index');

    // Experts Management
    Route::get('/experts', [ExpertController::class, 'index'])->name('experts.index');
    Route::get('/experts/{expert}', [ExpertController::class, 'show'])->name('experts.show');
    Route::post('/experts/{expert}/approve', [ExpertController::class, 'approve'])->name('experts.approve');
    Route::post('/experts/{expert}/reject', [ExpertController::class, 'reject'])->name('experts.reject');
    Route::post('/experts/{expert}/suspend', [ExpertController::class, 'suspend'])->name('experts.suspend');
    Route::post('/experts/{expert}/reactivate', [ExpertController::class, 'reactivate'])->name('experts.reactivate');

    // Categories Management (placeholder)
    Route::get('/categories', fn () => inertia('Admin/Categories/Index'))->name('categories.index');

    // Appointments Management (placeholder)
    Route::get('/appointments', fn () => inertia('Admin/Appointments/Index'))->name('appointments.index');

    // Transactions Management (placeholder)
    Route::get('/transactions', fn () => inertia('Admin/Transactions/Index'))->name('transactions.index');

    Route::get('/help-chatbot', [HelpChatbotCategoryController::class, 'index'])->name('help-chatbot.index');
    Route::post('/help-chatbot/categories', [HelpChatbotCategoryController::class, 'store'])->name('help-chatbot.categories.store');
    Route::put('/help-chatbot/categories/{category}', [HelpChatbotCategoryController::class, 'update'])->name('help-chatbot.categories.update');
    Route::patch('/help-chatbot/categories/{category}/toggle', [HelpChatbotCategoryController::class, 'toggle'])->name('help-chatbot.categories.toggle');
    Route::delete('/help-chatbot/categories/{category}', [HelpChatbotCategoryController::class, 'destroy'])->name('help-chatbot.categories.destroy');
    Route::post('/help-chatbot/questions', [HelpChatbotQuestionController::class, 'store'])->name('help-chatbot.questions.store');
    Route::put('/help-chatbot/questions/{question}', [HelpChatbotQuestionController::class, 'update'])->name('help-chatbot.questions.update');
    Route::patch('/help-chatbot/questions/{question}/toggle', [HelpChatbotQuestionController::class, 'toggle'])->name('help-chatbot.questions.toggle');
    Route::delete('/help-chatbot/questions/{question}', [HelpChatbotQuestionController::class, 'destroy'])->name('help-chatbot.questions.destroy');

    Route::get('/support-queue', [SupportQueueController::class, 'index'])->name('support-queue.index');

    Route::post('/support-cases/{supportCase}/notes', [SupportCaseOperationsController::class, 'storeNote'])
        ->name('support-cases.notes.store');

    Route::post('/support-cases/{supportCase}/resolve', [SupportCaseOperationsController::class, 'resolve'])
        ->name('support-cases.resolve');

    Route::post('/reschedule-requests/{rescheduleRequest}/approve', [AppointmentWorkflowController::class, 'approveReschedule'])
        ->name('reschedule-requests.approve');

    Route::post('/reschedule-requests/{rescheduleRequest}/decline', [AppointmentWorkflowController::class, 'declineReschedule'])
        ->name('reschedule-requests.decline');

    Route::post('/refund-requests/{refundRequest}/approve', [AppointmentWorkflowController::class, 'approveRefund'])
        ->name('refund-requests.approve');

    Route::post('/refund-requests/{refundRequest}/retry-gateway', [AppointmentWorkflowController::class, 'retryRefundGateway'])
        ->name('refund-requests.retry-gateway');

    Route::post('/refund-requests/{refundRequest}/decline', [AppointmentWorkflowController::class, 'declineRefund'])
        ->name('refund-requests.decline');

    // Settings (placeholder)
    Route::get('/settings', fn () => inertia('Admin/Settings/Index'))->name('settings.index');
});


// Operations_admin Dashboard
Route::middleware(['auth', 'verified', 'role:operations_admin'])->prefix('operations-admin')->name('operations-admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [App\Http\Controllers\OperationsAdmin\DashboardController::class, 'index'])->name('dashboard');

    // Experts / Consultants Verification
    Route::get('/experts', [App\Http\Controllers\OperationsAdmin\ExpertController::class, 'index'])->name('experts.index');
    Route::get('/experts/{expert}', [App\Http\Controllers\OperationsAdmin\ExpertController::class, 'show'])->name('experts.show');
    Route::post('/experts/{expert}/approve', [App\Http\Controllers\OperationsAdmin\ExpertController::class, 'approve'])->name('experts.approve');
    Route::post('/experts/{expert}/reject', [App\Http\Controllers\OperationsAdmin\ExpertController::class, 'reject'])->name('experts.reject');

    // Appointments monitoring
    Route::get('/appointments', [App\Http\Controllers\OperationsAdmin\AppointmentController::class, 'index'])->name('appointments.index');

    // Transactions monitoring
    Route::get('/transactions', [App\Http\Controllers\OperationsAdmin\TransactionController::class, 'index'])->name('transactions.index');
});
