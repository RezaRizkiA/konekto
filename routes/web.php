<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\GoogleCalendarController;
use App\Http\Controllers\Booking\AppointmentBookingController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Expert\AppointmentController as ExpertAppointment;
use App\Http\Controllers\Expert\AppointmentOutcomeController as ExpertAppointmentOutcome;
use App\Http\Controllers\Expert\AppointmentWorkflowController as ExpertAppointmentWorkflow;
use App\Http\Controllers\Expert\AvailabilityController as ExpertAvailability;
use App\Http\Controllers\Expert\BankAccountController as ExpertBankAccount;
use App\Http\Controllers\Expert\ConsultationPackageController as ExpertPackage;
use App\Http\Controllers\Expert\DashboardController as ExpertDashboard;
use App\Http\Controllers\Expert\ExpertController;
use App\Http\Controllers\Expert\OnboardingController;
use App\Http\Controllers\Expert\PayoutController as ExpertPayout;
use App\Http\Controllers\Expert\ProfileController as ExpertProfileController;
use App\Http\Controllers\Expert\ReviewController as ExpertReview;
use App\Http\Controllers\Expert\SkillController as ExpertSkill;
use App\Http\Controllers\Guest\LegalController;
use App\Http\Controllers\Guest\WelcomeController;
use App\Http\Controllers\HelpChatbotController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Payment\MidtransPaymentController;
use App\Http\Controllers\Profile\ExpertProfessionalProfileController;
use App\Http\Controllers\User\AppointmentController as UserAppointment;
use App\Http\Controllers\User\AppointmentDeliverableController;
use App\Http\Controllers\User\AppointmentMessageController;
use App\Http\Controllers\User\AppointmentPreparationController;
use App\Http\Controllers\User\AppointmentReviewController;
use App\Http\Controllers\User\AppointmentWorkflowController as UserAppointmentWorkflow;
use App\Http\Controllers\User\CheckoutRedirectController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\DashboardController as UserDashboard;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WelcomeController::class, 'index'])
    ->name('welcome');

Route::get('/terms', [LegalController::class, 'terms'])->name('terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');

// Legacy dashboard route - redirects based on role
Route::get('/dashboard', DashboardRedirectController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| start - Route Pemesanan Konsultasi
|--------------------------------------------------------------------------
*/
Route::get('/experts/{category?}/{subcategory?}', [ExpertController::class, 'index'])
    ->name('experts.index')
    ->where([
        'category' => '[a-zA-Z0-9\-]+',
        'subcategory' => '[a-zA-Z0-9\-]+',
    ]);

Route::get('/checkout/packages/{package}', [CheckoutRedirectController::class, 'redirect'])
    ->name('packages.checkout');

Route::post('/payments/midtrans/notification', [MidtransPaymentController::class, 'notification'])
    ->name('payments.midtrans.notification');

Route::middleware(['auth', 'verified'])->group(function () {
    // appointment booking
    Route::get('/bookings/{appointment}/checkout', [AppointmentBookingController::class, 'checkout'])
        ->name('bookings.checkout');

    Route::post('/bookings/{appointment}/cancel', [AppointmentBookingController::class, 'cancel'])
        ->name('bookings.cancel');

    Route::post('/bookings/{appointment}/payments/midtrans/snap-token', [MidtransPaymentController::class, 'snapToken'])
        ->name('bookings.midtrans.snap-token');

    Route::post('/bookings/{appointment}/payments/midtrans/sync-status', [MidtransPaymentController::class, 'syncStatus'])
        ->name('bookings.midtrans.sync-status');

    Route::get('/bookings/{appointment}/messages', [AppointmentMessageController::class, 'index'])
        ->name('bookings.messages.index');

    Route::post('/bookings/{appointment}/messages', [AppointmentMessageController::class, 'store'])
        ->name('bookings.messages.store');

    Route::put('/bookings/{appointment}/preparation', [AppointmentPreparationController::class, 'update'])
        ->name('bookings.preparation.update');

    Route::post('/bookings/{appointment}/preparation/documents', [AppointmentPreparationController::class, 'storeDocument'])
        ->name('bookings.preparation-documents.store');

    Route::get('/bookings/{appointment}/preparation/documents/{document}/download', [AppointmentPreparationController::class, 'download'])
        ->name('bookings.preparation-documents.download');

    Route::delete('/bookings/{appointment}/preparation/documents/{document}', [AppointmentPreparationController::class, 'destroy'])
        ->name('bookings.preparation-documents.destroy');

    Route::post('/bookings/{appointment}/deliverables', [AppointmentDeliverableController::class, 'store'])
        ->name('bookings.deliverables.store');

    Route::get('/bookings/{appointment}/deliverables/{deliverable}/download', [AppointmentDeliverableController::class, 'download'])
        ->name('bookings.deliverables.download');

    Route::delete('/bookings/{appointment}/deliverables/{deliverable}', [AppointmentDeliverableController::class, 'destroy'])
        ->name('bookings.deliverables.destroy');

    Route::post('/bookings/{appointment}/review', [AppointmentReviewController::class, 'store'])
        ->name('bookings.review.store');

    Route::post('/bookings/{appointment}/support-cases', [UserAppointmentWorkflow::class, 'support'])
        ->name('bookings.support-cases.store');

    Route::post('/bookings/{appointment}/reschedule-requests', [UserAppointmentWorkflow::class, 'reschedule'])
        ->name('bookings.reschedule-requests.store');

    Route::post('/bookings/reschedule-requests/{rescheduleRequest}/approve', [UserAppointmentWorkflow::class, 'approveReschedule'])
        ->name('bookings.reschedule-requests.approve');

    Route::post('/bookings/reschedule-requests/{rescheduleRequest}/decline', [UserAppointmentWorkflow::class, 'declineReschedule'])
        ->name('bookings.reschedule-requests.decline');

    Route::post('/bookings/{appointment}/refund-requests', [UserAppointmentWorkflow::class, 'refund'])
        ->name('bookings.refund-requests.store');
});
/*
|--------------------------------------------------------------------------
| end - Route Pemesanan Konsultasi
|--------------------------------------------------------------------------
*/

Route::get('/help-chatbot', [HelpChatbotController::class, 'index'])
    ->name('help-chatbot.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/basic', [ProfileController::class, 'updateBasic'])->name('profile.update-basic');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.update-avatar');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| User Routes
|--------------------------------------------------------------------------
*/

// User Dashboard & Profile (role:user only)
Route::middleware(['auth', 'verified', 'role:user,client_owner,employee'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserDashboard::class, 'index'])->name('dashboard');

    // Appointments Management
    Route::get('/appointments', [UserAppointment::class, 'index'])->name('appointments.index');
    Route::get('/appointment/{appointment}', [UserAppointment::class, 'show'])->name('appointment.show');

    // Profile Management
    Route::get('/profile', [UserProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/security', [UserProfileController::class, 'security'])->name('profile.security');
    Route::post('/profile', [UserProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [UserProfileController::class, 'updatePassword'])->name('profile.update-password');
    Route::delete('/profile', [UserProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Expert Routes
|--------------------------------------------------------------------------
*/

// Expert Onboarding (requires role:expert)
Route::middleware(['auth', 'role:expert', 'expert.onboarding'])->prefix('expert')->name('expert.')->group(function () {
    Route::get('onboarding', [OnboardingController::class, 'index'])->name('onboarding');
    Route::get('onboarding/profile', [OnboardingController::class, 'showProfile'])->name('onboarding.profile');
    Route::put('onboarding/profile', [OnboardingController::class, 'saveProfile'])->name('onboarding.profile.save')->middleware('throttle:10,1');
    Route::get('onboarding/skills', [OnboardingController::class, 'showSkills'])->name('onboarding.skills');
    Route::put('onboarding/skills', [OnboardingController::class, 'saveSkills'])->name('onboarding.skills.save')->middleware('throttle:10,1');
    Route::get('onboarding/availability', [OnboardingController::class, 'showAvailability'])->name('onboarding.availability');
    Route::put('onboarding/availability', [OnboardingController::class, 'saveAvailability'])->name('onboarding.availability.save')->middleware('throttle:10,1');
    Route::get('onboarding/packages', [OnboardingController::class, 'showPackages'])->name('onboarding.packages');

    // Per-package API management during onboarding (expert is not approved yet,
    // so `expert.packages.*` dashboard routes are unreachable here).
    Route::post('onboarding/packages/item', [ExpertPackage::class, 'store'])->name('onboarding.packages.store')->middleware('throttle:20,1');
    Route::put('onboarding/packages/item/{package}', [ExpertPackage::class, 'update'])->name('onboarding.packages.update')->middleware('throttle:20,1');
    Route::patch('onboarding/packages/item/{package}/toggle-active', [ExpertPackage::class, 'toggleActive'])->name('onboarding.packages.toggle-active')->middleware('throttle:20,1');
    Route::delete('onboarding/packages/item/{package}', [ExpertPackage::class, 'destroy'])->name('onboarding.packages.destroy')->middleware('throttle:20,1');
    Route::get('onboarding/verification', [OnboardingController::class, 'showVerification'])->name('onboarding.verification');
    Route::post('onboarding/submit', [OnboardingController::class, 'submit'])->name('onboarding.submit')->middleware('throttle:5,1');
    Route::get('onboarding/pending', [OnboardingController::class, 'pending'])->name('onboarding.pending');
    Route::get('onboarding/verify-email', [OnboardingController::class, 'verifyEmailNotice'])->name('onboarding.verify_email');
});

// Expert Dashboard (requires completed onboarding + verified)
Route::middleware(['auth', 'verified', 'role:expert', 'expert.onboarding', 'expert.approved'])->prefix('expert')->name('expert.')->group(function () {

    Route::get('/dashboard', [ExpertDashboard::class, 'index'])->name('dashboard');

    // Google Calendar Sync
    Route::get('/google-calendar/connect', [GoogleCalendarController::class, 'redirect'])->name('google-calendar.connect');
    Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('google-calendar.callback');
    Route::delete('/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('google-calendar.disconnect');

    // expert appointments management.
    Route::get('/appointments', [ExpertAppointment::class, 'index'])
        ->name('appointments.index');

    Route::get('/appointment/{appointment}', [ExpertAppointment::class, 'show'])
        ->name('appointment.show');

    Route::get('/appointments/{appointment}/json', [ExpertAppointment::class, 'showJson'])
        ->name('appointments.show-json');

    Route::post('/appointments/{appointment}/approve', [ExpertAppointmentWorkflow::class, 'approve'])
        ->name('appointments.approve');

    Route::post('/appointments/{appointment}/reject', [ExpertAppointmentWorkflow::class, 'reject'])
        ->name('appointments.reject');

    Route::post('/appointments/{appointment}/reschedule-proposals', [ExpertAppointmentWorkflow::class, 'proposeReschedule'])
        ->name('appointments.reschedule-proposals.store');

    Route::put('/appointments/{appointment}/meeting-link', [ExpertAppointmentWorkflow::class, 'updateMeetingLink'])
        ->name('appointments.meeting-link.update');

    Route::post('/appointments/{appointment}/complete', [ExpertAppointmentWorkflow::class, 'complete'])
        ->name('appointments.complete');

    Route::post('/appointments/{appointment}/outcome', [ExpertAppointmentOutcome::class, 'publish'])
        ->name('appointments.outcome.publish');

    Route::put('/appointments/{appointment}/session-artifacts', [ExpertAppointmentOutcome::class, 'artifacts'])
        ->name('appointments.session-artifacts.update');

    Route::post('/reschedule-requests/{rescheduleRequest}/approve', [ExpertAppointmentWorkflow::class, 'approveReschedule'])
        ->name('reschedule-requests.approve');

    Route::post('/reschedule-requests/{rescheduleRequest}/decline', [ExpertAppointmentWorkflow::class, 'declineReschedule'])
        ->name('reschedule-requests.decline');

    // Expert Availability Management
    Route::get('/availability', [ExpertAvailability::class, 'index'])->name('availability.index');
    Route::put('/availability', [ExpertAvailability::class, 'update'])->name('availability.update');

    // Expert Consultations Package Management
    Route::get('/packages', [ExpertPackage::class, 'index'])->name('packages.index');
    Route::post('/packages', [ExpertPackage::class, 'store'])->name('packages.store');
    Route::post('/packages/bulk', [ExpertPackage::class, 'bulkAction'])->name('packages.bulk');
    Route::put('/packages/{package}', [ExpertPackage::class, 'update'])->name('packages.update');
    Route::patch('/packages/{package}/toggle-active', [ExpertPackage::class, 'toggleActive'])->name('packages.toggle-active');
    Route::delete('/packages/{package}', [ExpertPackage::class, 'destroy'])->name('packages.destroy');

    // Expert Skills Management
    Route::get('/skills', [ExpertSkill::class, 'index'])->name('skills.index');
    Route::put('/skills', [ExpertSkill::class, 'update'])->name('skills.update');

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
    Route::get('/profile', [ExpertProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/professional', [ExpertProfileController::class, 'professional'])->name('profile.professional');
    Route::get('/profile/security', [ExpertProfileController::class, 'security'])->name('profile.security');
    Route::get('/profile/check-slug', [ExpertProfileController::class, 'checkSlug'])->name('profile.check-slug');
    Route::post('/profile', [ExpertProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ExpertProfileController::class, 'updatePassword'])->name('profile.update-password');
    Route::put('/profile/professional', [ExpertProfessionalProfileController::class, 'update'])->name('profile.update-professional');
    Route::delete('/profile', [ExpertProfileController::class, 'destroy'])->name('profile.destroy');
});

// Public Expert Profile & Booking Routes (Singular /expert/{slug})
Route::get('/expert/{expert:slug}', [ExpertController::class, 'show'])
    ->name('experts.show');

Route::get('/expert/{expert:slug}/available-slots', [AppointmentBookingController::class, 'availableSlots'])
    ->name('experts.available-slots');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/expert/{expert:slug}/bookings', [AppointmentBookingController::class, 'store'])
        ->name('experts.bookings.store');
});

require __DIR__ . '/auth.php';
