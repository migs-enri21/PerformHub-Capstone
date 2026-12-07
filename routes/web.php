<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ConcernReportController as AdminConcernReportController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventTypeController;
use App\Http\Controllers\Admin\FeatureRequestController as AdminFeatureRequestController;
use App\Http\Controllers\Admin\GenreController as AdminGenreController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\SpecialtyController as AdminSpecialtyController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\ConcernReportController;
use App\Http\Controllers\TalentProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Organizer\BookingController as OrganizerBookingController;
use App\Http\Controllers\Organizer\CancellationRequestController;
use App\Http\Controllers\Organizer\DashboardController as OrganizerDashboardController;
use App\Http\Controllers\Organizer\PerformerSearchController;
use App\Http\Controllers\Organizer\ProfileController as OrganizerProfileController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\Organizer\EventApplicationController as OrganizerEventApplicationController;
use App\Http\Controllers\Organizer\FeatureRequestController as OrganizerFeatureRequestController;
use App\Http\Controllers\Organizer\GoogleCalendarController as OrganizerGoogleCalendarController;
use App\Http\Controllers\Organizer\CalendarController;
use App\Http\Controllers\Performer\AvailabilityController;
use App\Http\Controllers\Performer\BookingController as PerformerBookingController;
use App\Http\Controllers\Performer\DashboardController as PerformerDashboardController;
use App\Http\Controllers\Performer\EventApplicationController;
use App\Http\Controllers\Performer\GoogleCalendarController;
use App\Http\Controllers\Performer\OrganizerProfileController as PerformerOrganizerProfileController;
use App\Http\Controllers\Performer\PortfolioController;
use App\Http\Controllers\Performer\ProfileController as PerformerProfileController;
use App\Http\Controllers\Performer\FeatureRequestController as PerformerFeatureRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/terms', 'terms')->name('terms');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::post('/onboarding/exit', [AuthController::class, 'cancelRegistration'])->name('onboarding.exit');
Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
Route::get('/onboarding/profile', [OnboardingController::class, 'showProfile'])->name('onboarding.profile');
Route::post('/onboarding/profile', [OnboardingController::class, 'storeProfile'])->name('onboarding.profile.store');
Route::get('/onboarding/verification', [OnboardingController::class, 'showVerification'])->name('onboarding.verification');
Route::post('/onboarding/verification', [OnboardingController::class, 'storeVerification'])->name('onboarding.verification.store');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding/complete', [OnboardingController::class, 'showComplete'])->name('onboarding.complete');
    Route::post('/onboarding/dismiss-banner', [OnboardingController::class, 'dismissBanner'])->name('onboarding.dismiss-banner');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/talent/{performer}', [TalentProfileController::class, 'show'])->name('talent.show');
});

Route::middleware(['auth', 'role:performer'])->prefix('performer')->name('performer.')->group(function () {
    Route::get('/dashboard', [PerformerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [PerformerProfileController::class, 'show'])->name('profile.show');
    Route::get('/organizers/{organizer}', [PerformerOrganizerProfileController::class, 'show'])->name('organizers.show');
    Route::get('/profile/edit', [PerformerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [PerformerProfileController::class, 'update'])->name('profile.update');
    Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
    Route::post('/portfolio', [PortfolioController::class, 'store'])->name('portfolio.store');
    Route::post('/portfolio/update', [PortfolioController::class, 'update'])->name('portfolio.update');
    Route::delete('/portfolio/batch', [PortfolioController::class, 'destroyBatch'])->name('portfolio.destroy-batch');
    Route::delete('/portfolio/{portfolio}', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    
    Route::middleware('full.access')->group(function () {
        Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
        Route::delete('/availability/{schedule}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');
        Route::get('/google-calendar/connect', [GoogleCalendarController::class, 'connect'])->name('google-calendar.connect');
        Route::get('/google-calendar/callback', [GoogleCalendarController::class, 'callback'])->name('google-calendar.callback');
        Route::post('/google-calendar/sync', [GoogleCalendarController::class, 'sync'])->name('google-calendar.sync');
        Route::post('/google-calendar/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('google-calendar.disconnect');
        Route::post('/bookings/{booking}/accept', [PerformerBookingController::class, 'accept'])->name('bookings.accept');
        Route::post('/bookings/{booking}/reject', [PerformerBookingController::class, 'reject'])->name('bookings.reject');
        Route::post('/bookings/{booking}/cancel-request', [PerformerBookingController::class, 'requestCancel'])->name('bookings.cancel-request');
        Route::post('/bookings/{booking}/signature-status', [PerformerBookingController::class, 'syncElectronicSignature'])->name('bookings.signature.sync');
        Route::post('/events/{event}/apply', [EventApplicationController::class, 'store'])->name('events.apply');
        Route::delete('/events/{event}/apply', [EventApplicationController::class, 'destroy'])->name('events.apply.cancel');
        Route::post('/feature-requests', [PerformerFeatureRequestController::class, 'store'])->name('feature-requests.store');
        Route::delete('/feature-requests/{featureRequest}', [PerformerFeatureRequestController::class, 'destroy'])->name('feature-requests.destroy');
    });
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::get('/bookings', [PerformerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [PerformerBookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/reports', [ConcernReportController::class, 'store'])->name('bookings.reports.store');
    Route::post('/bookings/{booking}/reports/{concernReport}/responses', [ConcernReportController::class, 'reply'])->name('bookings.reports.reply');
    Route::get('/bookings/{booking}/sign-contract', [PerformerBookingController::class, 'signContract'])->name('bookings.sign');
});

Route::middleware(['auth', 'role:organizer'])->prefix('organizer')->name('organizer.')->group(function () {
    Route::get('/dashboard', [OrganizerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/suggestions', [OrganizerDashboardController::class, 'suggestions'])->name('dashboard.suggestions');
    Route::get('/dashboard/activity', [OrganizerDashboardController::class, 'activity'])->name('dashboard.activity');
    Route::get('/profile', [OrganizerProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [OrganizerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [OrganizerProfileController::class, 'update'])->name('profile.update');
    Route::get('/performers', [PerformerSearchController::class, 'index'])->name('performers.index');
    Route::get('/performers/{performer}', [PerformerSearchController::class, 'show'])->name('performers.show');
    Route::get('/bookings/{booking}', [OrganizerBookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/reports', [ConcernReportController::class, 'store'])->name('bookings.reports.store');
    Route::post('/bookings/{booking}/reports/{concernReport}/responses', [ConcernReportController::class, 'reply'])->name('bookings.reports.reply');
    Route::get('/cancellation-requests', [CancellationRequestController::class, 'index'])->name('cancellation-requests.index');
    Route::get('/events', [OrganizerEventController::class, 'index'])->name('events.index');
    Route::post('/feature-requests', [OrganizerFeatureRequestController::class, 'store'])->name('feature-requests.store');
    Route::delete('/feature-requests/reviewed/{type}', [OrganizerFeatureRequestController::class, 'clearReviewed'])->name('feature-requests.clear-reviewed');
    Route::delete('/feature-requests/{featureRequest}', [OrganizerFeatureRequestController::class, 'destroy'])->name('feature-requests.destroy');
    Route::get('/events/create', [OrganizerEventController::class, 'create'])->middleware('full.access')->name('events.create');
    Route::post('/events', [OrganizerEventController::class, 'store'])->middleware('full.access')->name('events.store');
    Route::get('/events/{event}', [OrganizerEventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [OrganizerEventController::class, 'edit'])->middleware('full.access')->name('events.edit');
    Route::put('/events/{event}', [OrganizerEventController::class, 'update'])->middleware('full.access')->name('events.update');
    Route::delete('/events/{event}/media/{photo}', [OrganizerEventController::class, 'destroyMedia'])->middleware('full.access')->name('events.media.destroy');
    Route::patch('/events/{event}/complete', [OrganizerEventController::class, 'complete'])->middleware('full.access')->name('events.complete');
    Route::delete('/events/{event}', [OrganizerEventController::class, 'destroy'])->middleware('full.access')->name('events.destroy');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');

    Route::middleware('full.access')->group(function () {
        Route::get('/bookings/create/{performer}', [OrganizerBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings/{performer}', [OrganizerBookingController::class, 'store'])->name('bookings.store');
        Route::post('/bookings/{booking}/contract', [OrganizerBookingController::class, 'uploadContract'])->name('bookings.contract');
        Route::post('/bookings/{booking}/send-signature', [OrganizerBookingController::class, 'sendForSignature'])->name('bookings.signwell.send');
        Route::post('/bookings/{booking}/sync-signature', [OrganizerBookingController::class, 'syncSignatureStatus'])->name('bookings.signwell.sync');
        Route::post('/bookings/{booking}/complete', [OrganizerBookingController::class, 'complete'])->name('bookings.complete');
        Route::post('/bookings/{booking}/approve-cancel', [OrganizerBookingController::class, 'approveCancel'])->name('bookings.cancel.approve');
        Route::post('/bookings/{booking}/decline-cancel', [OrganizerBookingController::class, 'declineCancel'])->name('bookings.cancel.decline');
        Route::post('/events/{event}/applications/{application}/decline', [OrganizerEventApplicationController::class, 'decline'])->name('events.applications.decline');
        Route::patch('/events/{event}/cancel', [OrganizerEventController::class, 'cancel'])->name('events.cancel');
    });
    Route::prefix('calendar')->name('calendar.')->group(function () {
    Route::get('/connect', [OrganizerGoogleCalendarController::class, 'connect'])->name('connect');
    Route::post('/sync', [OrganizerGoogleCalendarController::class, 'sync'])->name('sync');
    Route::delete('/disconnect', [OrganizerGoogleCalendarController::class, 'disconnect'])->name('disconnect');
    });
    Route::get('/google-calendar/callback', [OrganizerGoogleCalendarController::class, 'callback'])->name('google-calendar.callback');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('/concerns', [AdminConcernReportController::class, 'index'])->name('concerns.index');
    Route::patch('/concerns/{concernReport}', [AdminConcernReportController::class, 'update'])->name('concerns.update');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/all', [AdminUserController::class, 'all'])->name('users.all');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/profile', [AdminUserController::class, 'showPerformerProfile'])->name('users.performer-profile');
    Route::post('/users/{user}/check-profile', [AdminUserController::class, 'checkProfile'])->name('users.check-profile');
    Route::post('/users/{user}/uncheck-profile', [AdminUserController::class, 'uncheckProfile'])->name('users.uncheck-profile');
    Route::post('/users/{user}/verify', [AdminUserController::class, 'verify'])->name('users.verify');
    Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle'])->name('categories.toggle');
    Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->name('categories.edit');
    Route::get('/categories/{category}', [AdminCategoryController::class, 'show'])->name('categories.show');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/event-types', [EventTypeController::class, 'index'])->name('event-types.index');
    Route::post('/event-types', [EventTypeController::class, 'store'])->name('event-types.store');
    Route::get('/event-types/{eventType}/edit', [EventTypeController::class, 'edit'])->name('event-types.edit');
    Route::get('/event-types/{eventType}', [EventTypeController::class, 'show'])->name('event-types.show');
    Route::put('/event-types/{eventType}', [EventTypeController::class, 'update'])->name('event-types.update');
    Route::delete('/event-types/{eventType}', [EventTypeController::class, 'destroy'])->name('event-types.destroy');
    Route::patch('/event-types/{eventType}/toggle', [EventTypeController::class, 'toggle'])->name('event-types.toggle');

    Route::get('/genres', [AdminGenreController::class, 'index'])->name('genres.index');
    Route::post('/genres', [AdminGenreController::class, 'store'])->name('genres.store');
    Route::patch('/genres/{genre}/toggle', [AdminGenreController::class, 'toggle'])->name('genres.toggle');
    Route::get('/genres/{genre}/edit', [AdminGenreController::class, 'edit'])->name('genres.edit');
    Route::get('/genres/{genre}', [AdminGenreController::class, 'show'])->name('genres.show');
    Route::put('/genres/{genre}', [AdminGenreController::class, 'update'])->name('genres.update');
    Route::delete('/genres/{genre}', [AdminGenreController::class, 'destroy'])->name('genres.destroy');

    Route::get('/specialties', [AdminSpecialtyController::class, 'index'])->name('specialties.index');
    Route::post('/specialties', [AdminSpecialtyController::class, 'store'])->name('specialties.store');
    Route::patch('/specialties/{specialty}/toggle', [AdminSpecialtyController::class, 'toggle'])->name('specialties.toggle');
    Route::get('/specialties/{specialty}/edit', [AdminSpecialtyController::class, 'edit'])->name('specialties.edit');
    Route::get('/specialties/{specialty}', [AdminSpecialtyController::class, 'show'])->name('specialties.show');
    Route::put('/specialties/{specialty}', [AdminSpecialtyController::class, 'update'])->name('specialties.update');
    Route::delete('/specialties/{specialty}', [AdminSpecialtyController::class, 'destroy'])->name('specialties.destroy');

    Route::get('/monitoring/bookings', [MonitoringController::class, 'bookings'])->name('monitoring.bookings');
    Route::get('/feature-requests', [AdminFeatureRequestController::class, 'index'])->name('feature-requests.index');
    Route::post('/feature-requests/{featureRequest}/approve', [AdminFeatureRequestController::class, 'approve'])->name('feature-requests.approve');
    Route::post('/feature-requests/{featureRequest}/reject', [AdminFeatureRequestController::class, 'reject'])->name('feature-requests.reject');
    Route::get('/events', [\App\Http\Controllers\Admin\EventController::class, 'index'])->name('events.index');
    Route::get('/events/{booking}', [\App\Http\Controllers\Admin\EventController::class, 'show'])->name('events.show');
});
