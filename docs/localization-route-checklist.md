# Kosova360 localization route checklist

Generated from `php artisan route:list --except-vendor --json` on 2026-11-26. This inventory has 85 GET/HEAD routes, including redirects, JSON responses, and media endpoints. A feature-test HTML result is not browser verification. View mapping and text-block counts remain pending unless noted.

| Route | URL | Main view/components or response | Text blocks identified | Bosnian | Turkish | Rendered verification |
|---|---|---|---:|---|---|---|
| home | / | home.blade.php; components/home/* (App\Http\Controllers\HomeController) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| about.redirect | /about-us | Redirect; no independent page (Closure) | TBD | Pending | Pending | Not verified |
| accessibility | /accessibility | public-placeholder.blade.php (App\Http\Controllers\PublicPageController@accessibility) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| account.complete.edit | /account/complete | Unmapped; inspect controller/route response (App\Http\Controllers\AccountCompletionController@edit) | TBD | Pending | Pending | Not verified |
| civic-rewards.admin.index | /admin/civic-rewards | Unmapped; inspect controller/route response (App\Http\Controllers\CivicRewardsAdminController@index) | TBD | Pending | Pending | Not verified |
| civic-rewards.impact | /civic-impact | Unmapped; inspect controller/route response (App\Http\Controllers\CivicRewardsController@index) | TBD | Pending | Pending | Not verified |
| civic-rewards.reward.image | /civic-impact/rewards/{reward}/image | Data/media response; no rendered page (App\Http\Controllers\CivicRewardsController@image) | TBD | Pending | Pending | Not verified |
| projects.index | /community-projects | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@projectsIndex) | TBD | Pending | Pending | Not verified |
| projects.create | /community-projects/create | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@createProject) | TBD | Pending | Pending | Not verified |
| projects.review.queue | /community-projects/review/queue | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@reviewQueue) | TBD | Pending | Pending | Not verified |
| projects.show | /community-projects/{proposal:slug} | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@showProject) | TBD | Pending | Pending | Not verified |
| projects.photo | /community-projects/{proposal:slug}/photo | Data/media response; no rendered page (App\Http\Controllers\TogetherKosovoController@projectPhoto) | TBD | Pending | Pending | Not verified |
| projects.progress.photo | /community-projects/{proposal:slug}/progress/{update}/photo | Data/media response; no rendered page (App\Http\Controllers\TogetherKosovoController@progressPhoto) | TBD | Pending | Pending | Not verified |
| contact | /contact | public-placeholder.blade.php (App\Http\Controllers\PublicPageController@contact) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| design-system | /design-system | Unmapped; inspect controller/route response (Illuminate\Routing\ViewController) | TBD | Pending | Pending | Not verified |
| password.request | /forgot-password | auth/password-email.blade.php (App\Http\Controllers\PasswordResetController@requestForm) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| intelligence.index | /intelligence | Unmapped; inspect controller/route response (App\Http\Controllers\IntelligenceController@index) | TBD | Pending | Pending | Not verified |
| reporting-intelligence.export | /intelligence/export | Unmapped; inspect controller/route response (App\Http\Controllers\ReportingIntelligenceController@export) | TBD | Pending | Pending | Not verified |
| reporting-intelligence.municipality | /intelligence/municipality | Unmapped; inspect controller/route response (App\Http\Controllers\ReportingIntelligenceController@municipality) | TBD | Pending | Pending | Not verified |
| reporting-intelligence.national | /intelligence/national | Unmapped; inspect controller/route response (App\Http\Controllers\ReportingIntelligenceController@national) | TBD | Pending | Pending | Not verified |
| reporting-intelligence.national.municipality | /intelligence/national/municipalities/{municipality} | Unmapped; inspect controller/route response (App\Http\Controllers\ReportingIntelligenceController@municipalityProfile) | TBD | Pending | Pending | Not verified |
| language.switch | /language/{locale} | Unmapped; inspect controller/route response (App\Http\Controllers\LanguageController) | TBD | Pending | Pending | Not verified |
| login | /login | auth/login.blade.php (App\Http\Controllers\AuthController@loginForm) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| community.admin.references | /municipal/admin/community/reference-data | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@manageReferenceData) | TBD | Pending | Pending | Not verified |
| language-intelligence.index | /municipal/admin/language-intelligence | Unmapped; inspect controller/route response (App\Http\Controllers\LanguageIntelligenceController@index) | TBD | Pending | Pending | Not verified |
| municipal.dashboard | /municipal/dashboard | Unmapped; inspect controller/route response (App\Http\Controllers\MunicipalDashboardController) | TBD | Pending | Pending | Not verified |
| community.staff.reports.index | /municipal/staff/community-reports | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@staffIndex) | TBD | Pending | Pending | Not verified |
| activity.index | /my-activity | activity/index.blade.php (App\Http\Controllers\MyActivityController) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| community.index | /my-community | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@index) | TBD | Pending | Pending | Not verified |
| community.announcements.index | /my-community/announcements | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@announcements) | TBD | Pending | Pending | Not verified |
| community.announcements.create | /my-community/announcements/create | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@createAnnouncement) | TBD | Pending | Pending | Not verified |
| community.announcements.manage | /my-community/announcements/manage | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@manageAnnouncements) | TBD | Pending | Pending | Not verified |
| community.directory | /my-community/issues | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@directory) | TBD | Pending | Pending | Not verified |
| community.public-report | /my-community/issues/{report:reference} | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@publicShow) | TBD | Pending | Pending | Not verified |
| community.map.index | /my-community/map | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityMapController@index) | TBD | Pending | Pending | Not verified |
| community.map.data | /my-community/map/data | Data/media response; no rendered page (App\Http\Controllers\CommunityMapController@data) | TBD | Pending | Pending | Not verified |
| community.municipality | /my-community/municipalities/{municipality:code} | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@municipality) | TBD | Pending | Pending | Not verified |
| community.localities | /my-community/municipalities/{municipality}/localities | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@localities) | TBD | Pending | Pending | Not verified |
| community.reports.index | /my-community/reports | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@myReports) | TBD | Pending | Pending | Not verified |
| community.reports.create | /my-community/reports/create | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@create) | TBD | Pending | Pending | Not verified |
| community.reports.show | /my-community/reports/{report:reference} | Unmapped; inspect controller/route response (App\Http\Controllers\CommunityController@show) | TBD | Pending | Pending | Not verified |
| community.reports.attachments.download | /my-community/reports/{report:reference}/attachments/{attachment} | Data/media response; no rendered page (App\Http\Controllers\CommunityController@downloadAttachment) | TBD | Pending | Pending | Not verified |
| notifications.index | /notifications | Unmapped; inspect controller/route response (App\Http\Controllers\NotificationController@index) | TBD | Pending | Pending | Not verified |
| notifications.preferences | /notifications/preferences | Unmapped; inspect controller/route response (App\Http\Controllers\NotificationController@preferences) | TBD | Pending | Pending | Not verified |
| notifications.unread-count | /notifications/unread-count | Data/media response; no rendered page (App\Http\Controllers\NotificationController@unreadCount) | TBD | Pending | Pending | Not verified |
| police.index | /police-services | police/*.blade.php; shared app layout (App\Http\Controllers\PoliceServiceController@index) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| police.resources | /police-services/resources | police/*.blade.php; shared app layout (App\Http\Controllers\PoliceServiceController@resources) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| police.safety | /police-services/safety | police/*.blade.php; shared app layout (App\Http\Controllers\PoliceServiceController@safety) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| police.admin.dashboard | /police/admin/dashboard | police/*.blade.php; shared app layout (App\Http\Controllers\PoliceAdminDashboardController) | TBD | Pending | Pending | Not verified |
| police.reports.index | /police/reports | Unmapped; inspect controller/route response (App\Http\Controllers\PoliceReportController@index) | TBD | Pending | Pending | Not verified |
| police.reports.confirmation | /police/reports/confirmation/{report} | Unmapped; inspect controller/route response (App\Http\Controllers\PoliceReportController@confirmation) | TBD | Pending | Pending | Not verified |
| police.reports.create | /police/reports/create | Unmapped; inspect controller/route response (App\Http\Controllers\PoliceReportController@create) | TBD | Pending | Pending | Not verified |
| police.reports.track | /police/reports/track | Unmapped; inspect controller/route response (App\Http\Controllers\PoliceReportController@trackForm) | TBD | Pending | Pending | Not verified |
| police.reports.show | /police/reports/{report:reference} | Unmapped; inspect controller/route response (App\Http\Controllers\PoliceReportController@show) | TBD | Pending | Pending | Not verified |
| police.reports.attachments.download | /police/reports/{report:reference}/attachments/{attachment} | Data/media response; no rendered page (App\Http\Controllers\PoliceReportController@downloadAttachment) | TBD | Pending | Pending | Not verified |
| police.staff.reports.index | /police/staff/reports | police/*.blade.php; shared app layout (App\Http\Controllers\PoliceReportController@staffIndex) | TBD | Pending | Pending | Not verified |
| privacy | /privacy | public-placeholder.blade.php (App\Http\Controllers\PublicPageController@privacy) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| register | /register | auth/register.blade.php (App\Http\Controllers\AuthController@registerForm) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| password.reset | /reset-password/{token} | auth/password-reset.blade.php (App\Http\Controllers\PasswordResetController@resetForm) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| search.index | /search | search/index.blade.php (App\Http\Controllers\SearchController@index) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| search.suggestions | /search/suggestions | Data/media response; no rendered page (App\Http\Controllers\SearchController@suggestions) | TBD | Pending | Pending | Not verified |
| smart.index | /smart-kosovo | smart/index.blade.php; shared app layout (App\Http\Controllers\PublicPageController@smart) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| smart.data | /smart-kosovo/data | Data/media response; no rendered page (App\Http\Controllers\PublicPageController@smartData) | TBD | Pending | Pending | Not verified |
| super-admin.account | /super-admin/account | Unmapped; inspect controller/route response (App\Http\Controllers\SuperAdminController@account) | TBD | Pending | Pending | Not verified |
| super-admin.administrators | /super-admin/administrators | Unmapped; inspect controller/route response (App\Http\Controllers\SuperAdminController@administrators) | TBD | Pending | Pending | Not verified |
| super-admin.dashboard | /super-admin/dashboard | Unmapped; inspect controller/route response (App\Http\Controllers\SuperAdminController@dashboard) | TBD | Pending | Pending | Not verified |
| super-admin.users | /super-admin/users | Unmapped; inspect controller/route response (App\Http\Controllers\SuperAdminController@users) | TBD | Pending | Pending | Not verified |
| terms | /terms | public-placeholder.blade.php (App\Http\Controllers\PublicPageController@terms) | TBD | Catalogs translated | Catalogs translated | Feature-test HTML passed; browser not opened |
| volunteering.index | /together-kosovo | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@index) | TBD | Pending | Pending | Not verified |
| volunteering.activities | /together-kosovo/activities | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@activities) | TBD | Pending | Pending | Not verified |
| volunteering.activities.show | /together-kosovo/activities/{activity:slug} | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@showActivity) | TBD | Pending | Pending | Not verified |
| volunteering.activities.cover | /together-kosovo/activities/{activity:slug}/cover | Data/media response; no rendered page (App\Http\Controllers\TogetherKosovoController@activityCover) | TBD | Pending | Pending | Not verified |
| volunteering.campaigns | /together-kosovo/campaigns | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@campaigns) | TBD | Pending | Pending | Not verified |
| volunteering.campaigns.show | /together-kosovo/campaigns/{campaign:slug} | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@showCampaign) | TBD | Pending | Pending | Not verified |
| volunteering.campaigns.cover | /together-kosovo/campaigns/{campaign:slug}/cover | Data/media response; no rendered page (App\Http\Controllers\TogetherKosovoController@campaignCover) | TBD | Pending | Pending | Not verified |
| volunteering.certificates.show | /together-kosovo/certificates/{certificate:reference} | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@certificates) | TBD | Pending | Pending | Not verified |
| volunteering.dashboard | /together-kosovo/dashboard | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@dashboard) | TBD | Pending | Pending | Not verified |
| volunteering.organizer | /together-kosovo/organizer | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@organizerDashboard) | TBD | Pending | Pending | Not verified |
| volunteering.activities.create | /together-kosovo/organizer/activities/create | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@createActivity) | TBD | Pending | Pending | Not verified |
| volunteering.activities.attendance | /together-kosovo/organizer/activities/{activity}/attendance | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@attendance) | TBD | Pending | Pending | Not verified |
| volunteering.campaigns.create | /together-kosovo/organizer/campaigns/create | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@createCampaign) | TBD | Pending | Pending | Not verified |
| volunteering.volunteers | /together-kosovo/volunteers | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@volunteers) | TBD | Pending | Pending | Not verified |
| volunteering.volunteers.show | /together-kosovo/volunteers/{volunteer} | Unmapped; inspect controller/route response (App\Http\Controllers\TogetherKosovoController@showVolunteer) | TBD | Pending | Pending | Not verified |
| volunteering.volunteers.photo | /together-kosovo/volunteers/{volunteer}/photo | Data/media response; no rendered page (App\Http\Controllers\TogetherKosovoController@profilePhoto) | TBD | Pending | Pending | Not verified |
| reports.track | /track-a-report | Redirect; no independent page (App\Http\Controllers\PublicPageController) | TBD | Pending | Pending | Not verified |
