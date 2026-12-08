<?php

use App\Http\Controllers\AccountCompletionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CivicRewardsAdminController;
use App\Http\Controllers\CivicRewardsController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityDuplicateReviewController;
use App\Http\Controllers\CommunityMapController;
use App\Http\Controllers\DuplicateIntelligenceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IntelligenceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LanguageIntelligenceController;
use App\Http\Controllers\MunicipalDashboardController;
use App\Http\Controllers\MyActivityController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PoliceAdminDashboardController;
use App\Http\Controllers\PoliceReportActionController;
use App\Http\Controllers\PoliceReportController;
use App\Http\Controllers\PoliceReportTranslationController;
use App\Http\Controllers\PoliceTicketController;
use App\Http\Controllers\PoliceServiceController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ReportingIntelligenceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TogetherKosovoController;
use App\Support\SupportedLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/language/{locale}', LanguageController::class)
    ->whereIn('locale', SupportedLocale::CODES)
    ->name('language.switch');

Route::controller(IntelligenceController::class)->prefix('intelligence')->name('intelligence.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/messages', 'send')->middleware('throttle:intelligence')->name('messages.store');
    Route::post('/clear', 'reset')->middleware('throttle:30,1')->name('clear');
    Route::post('/draft/handoff', 'handoff')->middleware(['auth', 'throttle:10,1'])->name('draft.handoff');
});

Route::controller(PoliceServiceController::class)->prefix('police-services')->name('police.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/safety', 'safety')->name('safety');
    Route::get('/resources', 'resources')->name('resources');
});

Route::controller(PoliceReportController::class)->prefix('police/reports')->name('police.reports.')->group(function (): void {
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    Route::get('/confirmation/{report}', 'confirmation')->name('confirmation');
    Route::get('/track', 'trackForm')->name('track');
    Route::post('/track', 'track')->middleware('throttle:5,1')->name('track.verify');
    Route::post('/track/translation-consent/grant', 'grantAnonymousTranslationConsent')
        ->middleware('throttle:5,1')->name('track.translation-consent.grant');
    Route::post('/track/translation-consent/revoke', 'revokeAnonymousTranslationConsent')
        ->middleware('throttle:5,1')->name('track.translation-consent.revoke');
    Route::middleware('auth')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{report:reference}', 'show')->name('show');
        Route::post('/{report:reference}/invalidate', 'invalidate')->name('invalidate');
        Route::post('/{report:reference}/restore-validity', 'restoreValidity')->name('restore-validity');
        Route::post('/{report:reference}/translation', [PoliceReportTranslationController::class, 'store'])
            ->middleware('throttle:10,1')->name('translation.store');
        Route::post('/{report:reference}/translation/consent', [PoliceReportTranslationController::class, 'grantConsent'])
            ->middleware('throttle:10,1')->name('translation.consent.grant');
        Route::post('/{report:reference}/translation/consent/revoke', [PoliceReportTranslationController::class, 'revokeConsent'])
            ->middleware('throttle:10,1')->name('translation.consent.revoke');
        Route::get('/{report:reference}/attachments/{attachment}', 'downloadAttachment')
            ->middleware('throttle:20,1')
            ->name('attachments.download');
        Route::get('/{report:reference}/attachments/{attachment}/preview', 'previewAttachment')
            ->middleware('throttle:30,1')
            ->name('attachments.preview');
    });
});

Route::prefix('police/staff/reports')->name('police.staff.reports.')->middleware('auth')->controller(PoliceReportController::class)->group(function (): void {
    Route::get('/', 'staffIndex')->name('index');
    Route::get('/invalidated', 'invalidatedIndex')->name('invalidated.index');
    Route::get('/invalidated/{report:reference}', 'invalidatedShow')->name('invalidated.show');
    Route::patch('/{report:reference}/status', 'updateStatus')->name('status');
    Route::post('/{report:reference}/invalidate', 'invalidate')->name('invalidate');
    Route::post('/{report:reference}/restore-validity', 'restoreValidity')->name('restore-validity');
    Route::post('/{report:reference}/notes', 'storeInternalNote')->name('notes');
});
Route::middleware('auth')->prefix('police/admin/reports')->name('police.admin.reports.')
    ->controller(PoliceReportActionController::class)->group(function (): void {
        Route::post('/{report:reference}/actions', 'store')
            ->middleware('throttle:10,1')->name('actions.store');
        Route::patch('/{report:reference}/actions/{action}', 'updateStatus')
            ->middleware('throttle:10,1')->name('actions.status');
    });
Route::middleware('auth')->prefix('police/admin/tickets')->name('police.admin.tickets.')
    ->controller(PoliceTicketController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{action}', 'show')->name('show');
        Route::patch('/{action}/status', 'updateStatus')
            ->middleware('throttle:10,1')->name('status');
    });
Route::get('/police/admin/dashboard', PoliceAdminDashboardController::class)
    ->middleware('auth')->name('police.admin.dashboard');

Route::middleware('auth')->controller(ReportingIntelligenceController::class)->prefix('intelligence')->name('reporting-intelligence.')->group(function (): void {
    Route::get('/municipality', 'municipality')->name('municipality');
    Route::get('/national', 'national')->name('national');
    Route::get('/national/municipalities/{municipality}', 'municipalityProfile')->name('national.municipality');
    Route::get('/export', 'export')->name('export');
    Route::post('/insights', 'insights')->middleware('throttle:5,1')->name('insights');
});

Route::controller(AuthController::class)->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', 'loginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:5,1')->name('login.store');
        Route::get('/register', 'registerForm')->name('register');
        Route::post('/register', 'register')->middleware('throttle:5,1')->name('register.store');
    });

    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});

Route::middleware('guest')->controller(PasswordResetController::class)->group(function (): void {
    Route::get('/forgot-password', 'requestForm')->name('password.request');
    Route::post('/forgot-password', 'sendLink')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->controller(AccountCompletionController::class)->prefix('account/complete')->name('account.complete.')->group(function (): void {
    Route::get('/', 'edit')->name('edit');
    Route::put('/municipality', 'update')->middleware('throttle:5,1')->name('municipality.update');
});

Route::get('/about-us', fn () => redirect()->route('home'))->name('about.redirect');

Route::controller(PublicPageController::class)->group(function (): void {
    Route::get('/smart-kosovo', 'smart')->name('smart.index');
    Route::get('/smart-kosovo/data', 'smartData')->middleware('auth')->name('smart.data');
    Route::get('/track-a-report', fn () => redirect()->route('police.reports.track'))->name('reports.track');
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/terms', 'terms')->name('terms');
    Route::get('/accessibility', 'accessibility')->name('accessibility');
    Route::get('/contact', 'contact')->name('contact');
});

Route::controller(SearchController::class)->group(function (): void {
    Route::get('/search', 'index')->middleware('throttle:60,1')->name('search.index');
    Route::get('/search/suggestions', 'suggestions')->middleware('throttle:30,1')->name('search.suggestions');
});

Route::middleware('auth')->controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/unread-count', 'unreadCount')->middleware('throttle:30,1')->name('unread-count');
    Route::post('/read-all', 'markAllRead')->name('read-all');
    Route::patch('/{notification}/read', 'markRead')->name('read');
    Route::get('/preferences', 'preferences')->name('preferences');
    Route::put('/preferences', 'updatePreferences')->name('preferences.update');
});

Route::middleware('auth')->prefix('civic-impact')->name('civic-rewards.')->controller(CivicRewardsController::class)->group(function (): void {
    Route::get('/', 'index')->name('impact');
    Route::get('/rewards/{reward}/image', 'image')->name('reward.image');
    Route::post('/rewards/{reward}/redeem', 'redeem')->middleware('throttle:10,1')->name('redeem');
});
Route::middleware('auth')->prefix('admin/civic-rewards')->name('civic-rewards.admin.')->controller(CivicRewardsAdminController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/catalogue', 'storeReward')->name('catalogue.store');
    Route::patch('/catalogue/{reward}', 'updateReward')->name('catalogue.update');
    Route::put('/configuration', 'updateConfiguration')->name('configuration.update');
    Route::patch('/redemptions/{redemption}', 'review')->name('redemptions.review');
    Route::patch('/redemptions/{redemption}/fulfill', 'fulfill')->name('redemptions.fulfill');
    Route::post('/adjustments', 'adjust')->name('adjustments.store');
});

Route::controller(TogetherKosovoController::class)->group(function (): void {
    Route::get('/together-kosovo', 'index')->name('volunteering.index');
    Route::get('/together-kosovo/volunteers', 'volunteers')->name('volunteering.volunteers');
    Route::get('/together-kosovo/volunteers/{volunteer}', 'showVolunteer')->name('volunteering.volunteers.show');
    Route::get('/together-kosovo/volunteers/{volunteer}/photo', 'profilePhoto')->name('volunteering.volunteers.photo');
    Route::get('/together-kosovo/activities', 'activities')->name('volunteering.activities');
    Route::get('/together-kosovo/activities/{activity:slug}', 'showActivity')->name('volunteering.activities.show');
    Route::get('/together-kosovo/activities/{activity:slug}/cover', 'activityCover')->name('volunteering.activities.cover');
    Route::get('/together-kosovo/campaigns', 'campaigns')->name('volunteering.campaigns');
    Route::get('/together-kosovo/campaigns/{campaign:slug}', 'showCampaign')->name('volunteering.campaigns.show');
    Route::get('/together-kosovo/campaigns/{campaign:slug}/cover', 'campaignCover')->name('volunteering.campaigns.cover');
    Route::get('/community-projects', 'projectsIndex')->name('projects.index');
    Route::get('/community-projects/create', 'createProject')->middleware('auth')->name('projects.create');
    Route::get('/community-projects/{proposal:slug}', 'showProject')->name('projects.show');
    Route::get('/community-projects/{proposal:slug}/photo', 'projectPhoto')->name('projects.photo');
    Route::get('/community-projects/{proposal:slug}/progress/{update}/photo', 'progressPhoto')->name('projects.progress.photo');
});

Route::middleware('auth')->controller(TogetherKosovoController::class)->group(function (): void {
    Route::get('/together-kosovo/dashboard', 'dashboard')->name('volunteering.dashboard');
    Route::patch('/together-kosovo/notifications/{notification}/read', 'markNotificationRead')->name('volunteering.notifications.read');
    Route::put('/together-kosovo/profile', 'saveProfile')->name('volunteering.profile.update');
    Route::post('/together-kosovo/activities/{activity:slug}/register', 'register')
        ->middleware('throttle:10,1')->name('volunteering.activities.register');
    Route::delete('/together-kosovo/registrations/{registration}', 'cancelRegistration')
        ->name('volunteering.registrations.cancel');
    Route::get('/together-kosovo/certificates/{certificate:reference}', 'certificates')->name('volunteering.certificates.show');

    Route::get('/together-kosovo/organizer', 'organizerDashboard')->name('volunteering.organizer');
    Route::get('/together-kosovo/organizer/activities/create', 'createActivity')->name('volunteering.activities.create');
    Route::post('/together-kosovo/organizer/activities', 'storeActivity')->name('volunteering.activities.store');
    Route::patch('/together-kosovo/organizer/activities/{activity}/rewards', 'updateActivityReward')->name('volunteering.activities.rewards.update');
    Route::patch('/together-kosovo/organizer/activities/{activity}/approval', 'approveActivity')->name('volunteering.activities.approve');
    Route::get('/together-kosovo/organizer/activities/{activity}/attendance', 'attendance')->name('volunteering.activities.attendance');
    Route::post('/together-kosovo/organizer/activities/{activity}/attendance', 'recordAttendance')->name('volunteering.activities.attendance.store');
    Route::post('/together-kosovo/organizer/activities/{activity}/complete', 'completeActivity')->name('volunteering.activities.complete');
    Route::post('/together-kosovo/organizer/activities/{activity}/updates', 'storeActivityUpdate')->name('volunteering.activities.updates.store');

    Route::get('/together-kosovo/organizer/campaigns/create', 'createCampaign')->name('volunteering.campaigns.create');
    Route::post('/together-kosovo/organizer/campaigns', 'storeCampaign')->name('volunteering.campaigns.store');
    Route::patch('/together-kosovo/organizer/campaigns/{campaign}/approval', 'approveCampaign')->name('volunteering.campaigns.approve');

    Route::post('/community-projects', 'storeProject')->middleware('throttle:5,1')->name('projects.store');
    Route::post('/community-projects/{proposal:slug}/support', 'toggleProjectSupport')->name('projects.support');
    Route::get('/community-projects/review/queue', 'reviewQueue')->name('projects.review.queue');
    Route::patch('/community-projects/{proposal:slug}/review', 'reviewProject')->name('projects.review');
    Route::post('/community-projects/{proposal:slug}/progress', 'storeProjectProgress')->name('projects.progress.store');
});

Route::get('/my-community', [CommunityController::class, 'index'])->name('community.index');
Route::middleware('auth')->prefix('my-community/map')->name('community.map.')->controller(CommunityMapController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/data', 'data')->middleware('throttle:60,1')->name('data');
});
Route::get('/my-community/issues', [CommunityController::class, 'directory'])->name('community.directory');
Route::get('/my-community/issues/{report:reference}', [CommunityController::class, 'publicShow'])->name('community.public-report');
Route::get('/my-community/municipalities/{municipality:code}', [CommunityController::class, 'municipality'])->name('community.municipality');
Route::get('/my-community/announcements', [CommunityController::class, 'announcements'])->name('community.announcements.index');
Route::get('/my-community/municipalities/{municipality}/localities', [CommunityController::class, 'localities'])
    ->middleware('throttle:30,1')
    ->name('community.localities');
Route::middleware(['auth', 'throttle:duplicate-suggestions'])->post('/my-community/duplicate-suggestions', [DuplicateIntelligenceController::class, 'suggestions'])
    ->name('community.duplicate-suggestions');

Route::middleware('auth')->group(function (): void {
    Route::get('/my-activity', MyActivityController::class)->name('activity.index');
    Route::post('/my-activity/password-reset', [MyActivityController::class, 'sendPasswordReset'])
        ->middleware('throttle:3,1')->name('activity.password-reset');
    Route::put('/my-activity/account', [MyActivityController::class, 'updateAccount'])
        ->middleware('throttle:10,1')->name('activity.account.update');
    Route::get('/municipal/dashboard', MunicipalDashboardController::class)->name('municipal.dashboard');
    Route::get('/my-community/reports/create', [CommunityController::class, 'create'])->name('community.reports.create');
    Route::post('/my-community/reports', [CommunityController::class, 'store'])->middleware('throttle:5,1')->name('community.reports.store');
    Route::get('/my-community/reports', [CommunityController::class, 'myReports'])->name('community.reports.index');
    Route::get('/my-community/reports/{report:reference}', [CommunityController::class, 'show'])->name('community.reports.show');
    Route::get('/my-community/reports/{report:reference}/attachments/{attachment}', [CommunityController::class, 'downloadAttachment'])
        ->middleware('throttle:20,1')
        ->name('community.reports.attachments.download');
    Route::get('/my-community/reports/{report:reference}/attachments/{attachment}/preview', [CommunityController::class, 'previewAttachment'])
        ->middleware('throttle:30,1')
        ->name('community.reports.attachments.preview');
    Route::get('/my-community/announcements/create', [CommunityController::class, 'createAnnouncement'])->name('community.announcements.create');
    Route::post('/my-community/announcements', [CommunityController::class, 'storeAnnouncement'])->name('community.announcements.store');
    Route::get('/my-community/announcements/manage', [CommunityController::class, 'manageAnnouncements'])->name('community.announcements.manage');
    Route::patch('/my-community/announcements/{announcement}/approval', [CommunityController::class, 'approveAnnouncement'])
        ->name('community.announcements.approval');
});

Route::middleware('auth')->prefix('super-admin')->name('super-admin.')->controller(SuperAdminController::class)->group(function (): void {
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/users', 'users')->name('users');
    Route::patch('/users/{user}/status', 'updateUserStatus')->middleware('throttle:30,1')->name('users.status');
    Route::get('/administrators', 'administrators')->name('administrators');
    Route::get('/account', 'account')->name('account');
    Route::put('/account', 'updateAccount')->middleware('throttle:10,1')->name('account.update');
    Route::post('/administrators', 'createAdministrator')->middleware('throttle:10,1')->name('administrators.store');
    Route::patch('/administrators/{user}', 'updateAdministrator')->middleware('throttle:30,1')->name('administrators.update');
    Route::post('/administrators/{user}/password-reset', 'sendAdministratorPasswordReset')->middleware('throttle:5,1')->name('administrators.password-reset');
});

Route::prefix('municipal/staff/community-reports')->name('community.staff.reports.')->middleware('auth')->group(function (): void {
    Route::get('/', [CommunityController::class, 'staffIndex'])->name('index');
    Route::get('/invalidated', [CommunityController::class, 'invalidatedIndex'])->name('invalidated.index');
    Route::get('/invalidated/{report:reference}', [CommunityController::class, 'invalidatedShow'])->name('invalidated.show');
    Route::patch('/{report:reference}/duplicate-matches/{match}', [CommunityDuplicateReviewController::class, 'update'])->name('duplicates.review');
    Route::patch('/{report:reference}/status', [CommunityController::class, 'updateStatus'])->name('status');
    Route::post('/{report:reference}/invalidate', [CommunityController::class, 'invalidate'])->name('invalidate');
    Route::post('/{report:reference}/restore-validity', [CommunityController::class, 'restoreValidity'])->name('restore-validity');
    Route::patch('/{report:reference}/assignment', [CommunityController::class, 'assign'])->name('assignment');
    Route::post('/{report:reference}/notes', [CommunityController::class, 'storeInternalNote'])->name('notes');
    Route::post('/{report:reference}/approve-public', [CommunityController::class, 'approve'])->name('approve');
});
Route::middleware('auth')->prefix('municipal/admin/language-intelligence')->name('language-intelligence.')->controller(LanguageIntelligenceController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::patch('/translations/{translation}', 'approve')->name('approve');
    Route::post('/glossary', 'storeGlossaryTerm')->name('glossary.store');
    Route::patch('/glossary/{term}', 'toggleGlossaryTerm')->name('glossary.toggle');
});

if (app()->environment('local')) {
    Route::view('/design-system', 'style-guide')->name('design-system');
}
