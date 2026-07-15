<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AppointmentWorkflowController;
use App\Http\Controllers\Admin\ConsultationReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpertController;
use App\Http\Controllers\Admin\HelpChatbotCategoryController;
use App\Http\Controllers\Admin\HelpChatbotQuestionController;
use App\Http\Controllers\Admin\OperationsAdminController;
use App\Http\Controllers\Admin\RoleAccessController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\SkillTaxonomyController;
use App\Http\Controllers\Admin\SupportCaseOperationsController;
use App\Http\Controllers\Admin\SupportQueueController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Protected routes for admin panel. All routes use auth, verified,
| admin role boundary, and granular permission middleware.
|
*/

Route::middleware(['auth', 'verified', 'role:admin,operations_admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:settings.view|users.view|experts.view|appointments.view|transactions.view')
        ->name('dashboard');

    // Users Management
    Route::get('/users', [UserManagementController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');

    Route::get('/users/{user}', [UserManagementController::class, 'show'])
        ->middleware('permission:users.view')
        ->withTrashed()
        ->name('users.show');

    Route::patch('/users/{user}', [UserManagementController::class, 'update'])
        ->middleware('permission:users.update')
        ->name('users.update');

    Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])
        ->middleware('permission:users.update')
        ->name('users.status.update');

    Route::patch('/users/{user}/restore', [UserManagementController::class, 'restore'])
        ->middleware('permission:users.update')
        ->withTrashed()
        ->name('users.restore');

    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])
        ->middleware('permission:users.delete')
        ->name('users.destroy');

    // Operations Admins Management
    Route::get('/operations-admins', [OperationsAdminController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('operations-admins.index');

    Route::post('/operations-admins', [OperationsAdminController::class, 'store'])
        ->middleware('permission:users.create')
        ->name('operations-admins.store');

    Route::get('/operations-admins/{user}', [OperationsAdminController::class, 'show'])
        ->middleware('permission:users.view')
        ->withTrashed()
        ->name('operations-admins.show');

    Route::patch('/operations-admins/{user}', [OperationsAdminController::class, 'update'])
        ->middleware('permission:users.update')
        ->name('operations-admins.update');

    Route::patch('/operations-admins/{user}/status', [OperationsAdminController::class, 'updateStatus'])
        ->middleware('permission:users.update')
        ->name('operations-admins.status.update');

    Route::patch('/operations-admins/{user}/permissions', [OperationsAdminController::class, 'updatePermissions'])
        ->middleware('permission:users.update')
        ->name('operations-admins.permissions.update');

    Route::patch('/operations-admins/{user}/restore', [OperationsAdminController::class, 'restore'])
        ->middleware('permission:users.update')
        ->withTrashed()
        ->name('operations-admins.restore');

    Route::delete('/operations-admins/{user}', [OperationsAdminController::class, 'destroy'])
        ->middleware('permission:users.delete')
        ->name('operations-admins.destroy');

    // Experts Management
    Route::middleware('permission:experts.view')->group(function () {
        Route::get('/experts', [ExpertController::class, 'index'])->name('experts.index');
        Route::get('/experts/{expert}', [ExpertController::class, 'show'])->name('experts.show');
    });

    Route::middleware('permission:experts.verify')->group(function () {
        Route::post('/experts/{expert}/approve', [ExpertController::class, 'approve'])->name('experts.approve');
        Route::post('/experts/{expert}/reject', [ExpertController::class, 'reject'])->name('experts.reject');
    });

    Route::middleware('permission:experts.update')->group(function () {
        Route::post('/experts/{expert}/suspend', [ExpertController::class, 'suspend'])->name('experts.suspend');
        Route::post('/experts/{expert}/reactivate', [ExpertController::class, 'reactivate'])->name('experts.reactivate');
    });

    // Skills Management
    Route::get('/skills', [SkillTaxonomyController::class, 'index'])
        ->middleware('permission:categories.view')
        ->name('skills.index');

    Route::put('/skills/categories/reorder', [SkillTaxonomyController::class, 'reorderCategories'])
        ->middleware('permission:categories.update')
        ->name('skills.categories.reorder');

    Route::post('/skills/categories', [SkillTaxonomyController::class, 'storeCategory'])
        ->middleware('permission:categories.create')
        ->name('skills.categories.store');
    Route::put('/skills/categories/{category}', [SkillTaxonomyController::class, 'updateCategory'])
        ->middleware('permission:categories.update')
        ->name('skills.categories.update');
    Route::patch('/skills/categories/{category}/toggle', [SkillTaxonomyController::class, 'toggleCategory'])
        ->middleware('permission:categories.update')
        ->name('skills.categories.toggle');
    Route::delete('/skills/categories/{category}', [SkillTaxonomyController::class, 'destroyCategory'])
        ->middleware('permission:categories.delete')
        ->name('skills.categories.destroy');

    Route::put('/skills/sub-categories/reorder', [SkillTaxonomyController::class, 'reorderSubCategories'])
        ->middleware('permission:categories.update')
        ->name('skills.sub-categories.reorder');

    Route::post('/skills/sub-categories', [SkillTaxonomyController::class, 'storeSubCategory'])
        ->middleware('permission:categories.create')
        ->name('skills.sub-categories.store');
    Route::put('/skills/sub-categories/{subCategory}', [SkillTaxonomyController::class, 'updateSubCategory'])
        ->middleware('permission:categories.update')
        ->name('skills.sub-categories.update');
    Route::patch('/skills/sub-categories/{subCategory}/toggle', [SkillTaxonomyController::class, 'toggleSubCategory'])
        ->middleware('permission:categories.update')
        ->name('skills.sub-categories.toggle');
    Route::delete('/skills/sub-categories/{subCategory}', [SkillTaxonomyController::class, 'destroySubCategory'])
        ->middleware('permission:categories.delete')
        ->name('skills.sub-categories.destroy');

    Route::post('/skills/items', [SkillTaxonomyController::class, 'storeSkill'])
        ->middleware('permission:categories.create')
        ->name('skills.items.store');
    Route::put('/skills/items/{skill}', [SkillTaxonomyController::class, 'updateSkill'])
        ->middleware('permission:categories.update')
        ->name('skills.items.update');
    Route::patch('/skills/items/{skill}/toggle', [SkillTaxonomyController::class, 'toggleSkill'])
        ->middleware('permission:categories.update')
        ->name('skills.items.toggle');
    Route::delete('/skills/items/{skill}', [SkillTaxonomyController::class, 'destroySkill'])
        ->middleware('permission:categories.delete')
        ->name('skills.items.destroy');

    Route::get('/categories', [SkillTaxonomyController::class, 'index'])
        ->middleware('permission:categories.view')
        ->name('categories.index');

    // Appointments Management
    Route::get('/appointments', [AppointmentController::class, 'index'])
        ->middleware('permission:appointments.view')
        ->name('appointments.index');

    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])
        ->middleware('permission:appointments.view')
        ->name('appointments.show');

    Route::post('/appointments/{appointment}/force-cancel', [AppointmentController::class, 'forceCancel'])
        ->middleware('permission:appointments.update')
        ->name('appointments.force-cancel');

    Route::post('/appointments/{appointment}/force-complete', [AppointmentController::class, 'forceComplete'])
        ->middleware('permission:appointments.update')
        ->name('appointments.force-complete');

    Route::put('/appointments/{appointment}/force-meeting-link', [AppointmentController::class, 'updateMeetingLink'])
        ->middleware('permission:appointments.update')
        ->name('appointments.force-meeting-link');


    // Transactions Management
    Route::get('/transactions', [TransactionController::class, 'index'])
        ->middleware('permission:transactions.view')
        ->name('transactions.index');

    Route::get('/reports/consultations', [ConsultationReportController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('reports.consultations.index');

    Route::get('/reports/consultations/export', [ConsultationReportController::class, 'export'])
        ->middleware('permission:reports.view')
        ->name('reports.consultations.export');

    Route::get('/roles', [RoleAccessController::class, 'index'])
        ->middleware('permission:roles.view')
        ->name('roles.index');

    Route::put('/roles/{role}', [RoleAccessController::class, 'update'])
        ->middleware('permission:roles.update')
        ->name('roles.update');

    Route::middleware('permission:settings.view')->group(function () {
        Route::get('/help-chatbot', [HelpChatbotCategoryController::class, 'index'])->name('help-chatbot.index');
        Route::post('/help-chatbot/categories', [HelpChatbotCategoryController::class, 'store'])->name('help-chatbot.categories.store');
        Route::put('/help-chatbot/categories/{category}', [HelpChatbotCategoryController::class, 'update'])->name('help-chatbot.categories.update');
        Route::patch('/help-chatbot/categories/{category}/toggle', [HelpChatbotCategoryController::class, 'toggle'])->name('help-chatbot.categories.toggle');
        Route::delete('/help-chatbot/categories/{category}', [HelpChatbotCategoryController::class, 'destroy'])->name('help-chatbot.categories.destroy');
        Route::post('/help-chatbot/questions', [HelpChatbotQuestionController::class, 'store'])->name('help-chatbot.questions.store');
        Route::put('/help-chatbot/questions/{question}', [HelpChatbotQuestionController::class, 'update'])->name('help-chatbot.questions.update');
        Route::patch('/help-chatbot/questions/{question}/toggle', [HelpChatbotQuestionController::class, 'toggle'])->name('help-chatbot.questions.toggle');
        Route::delete('/help-chatbot/questions/{question}', [HelpChatbotQuestionController::class, 'destroy'])->name('help-chatbot.questions.destroy');
    });

    Route::get('/support-queue', [SupportQueueController::class, 'index'])
        ->middleware('permission:appointments.view')
        ->name('support-queue.index');

    Route::post('/support-cases/{supportCase}/notes', [SupportCaseOperationsController::class, 'storeNote'])
        ->middleware('permission:appointments.update')
        ->name('support-cases.notes.store');

    Route::post('/support-cases/{supportCase}/resolve', [SupportCaseOperationsController::class, 'resolve'])
        ->middleware('permission:appointments.update')
        ->name('support-cases.resolve');

    Route::post('/reschedule-requests/{rescheduleRequest}/approve', [AppointmentWorkflowController::class, 'approveReschedule'])
        ->middleware('permission:appointments.update')
        ->name('reschedule-requests.approve');

    Route::post('/reschedule-requests/{rescheduleRequest}/decline', [AppointmentWorkflowController::class, 'declineReschedule'])
        ->middleware('permission:appointments.update')
        ->name('reschedule-requests.decline');

    Route::post('/refund-requests/{refundRequest}/approve', [AppointmentWorkflowController::class, 'approveRefund'])
        ->middleware('permission:transactions.refund')
        ->name('refund-requests.approve');

    Route::post('/refund-requests/{refundRequest}/retry-gateway', [AppointmentWorkflowController::class, 'retryRefundGateway'])
        ->middleware('permission:transactions.refund')
        ->name('refund-requests.retry-gateway');

    Route::post('/refund-requests/{refundRequest}/decline', [AppointmentWorkflowController::class, 'declineRefund'])
        ->middleware('permission:transactions.refund')
        ->name('refund-requests.decline');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])
        ->middleware('permission:settings.view')
        ->name('settings.index');

    Route::get('/settings/integrations', [IntegrationController::class, 'index'])
        ->middleware('permission:settings.view')
        ->name('settings.integrations.index');

    Route::put('/settings/integrations', [IntegrationController::class, 'update'])
        ->middleware('permission:settings.update')
        ->name('settings.integrations.update');

    Route::post('/settings/integrations/test', [IntegrationController::class, 'testConnection'])
        ->middleware('permission:settings.update')
        ->name('settings.integrations.test');
});
