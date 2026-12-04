<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\HealthProfileController;
use App\Http\Controllers\SeniorRegisterController;
use App\Http\Controllers\SeniorAccountClaimController;
use App\Http\Controllers\SeniorLoginController;
use App\Http\Controllers\SeniorHealthCheckController;
use App\Http\Controllers\SeniorPortalController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\EncoderController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\SystemAdminController;
use App\Http\Controllers\MswdoPresidentController;
use App\Http\Controllers\FederationPresidentController;
use App\Http\Controllers\SeniorIdHandoffController;
use App\Http\Controllers\HeadArchiveRequestController;
use App\Http\Controllers\PensionNoShowScheduleController;
use App\Http\Controllers\LguRosterController;
use App\Http\Controllers\MasterlistSubmissionController;


/*
|--------------------------------------------------------------------------
| Public / Static Pages
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    $eventHistory = \App\Services\EventGallery::recent(10);

    return view('welcome', compact('eventHistory'));
})->middleware('portal.guest');

Route::get('/services', function () {
    return view('services');
})->middleware('portal.guest');

// Need help?: file a concern (a ticket with a random number) and track it, without logging in.
Route::post('/help/tickets', [\App\Http\Controllers\HelpController::class, 'store'])
    ->middleware('throttle:6,10')
    ->name('help.store');
Route::get('/help/track', [\App\Http\Controllers\HelpController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('help.track');

Route::get('/about', function () {
    return view('about');
})->middleware('portal.guest')->name('about');

Route::get('/osca', function () {
    $officeMembers = DB::table('osca_members')
        ->whereIn('group_key', ['executive', 'office_leader', 'office_staff'])
        ->whereNull('archived_at')
        ->orderBy('group_key')
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get()
        ->groupBy('group_key');

    $barangayPresidents = DB::table('barangays')
        ->leftJoin('barangay_admin_accounts', function ($join) {
            $join->on('barangays.id', '=', 'barangay_admin_accounts.barangay_id')
                ->where('barangay_admin_accounts.status', '=', 'Active')
                ->whereNull('barangay_admin_accounts.archived_at');
        })
        ->leftJoin('osca_members', function ($join) {
            $join->on('barangays.id', '=', 'osca_members.barangay_id')
                ->where('osca_members.group_key', '=', 'barangay')
                ->whereNull('osca_members.archived_at');
        })
        ->select(
            'barangays.name as barangay',
            'barangay_admin_accounts.brgy_staff_name as name',
            'osca_members.photo_path'
        )
        ->orderBy('barangays.name')
        ->get();

    return view('osca', compact('officeMembers', 'barangayPresidents'));
})->middleware('portal.guest');

Route::get('/login', function () {
    return view('auth.login-choice');
})->middleware('portal.guest')->name('login.choice');


/*
|--------------------------------------------------------------------------
| Messaging / Chat
|--------------------------------------------------------------------------
| Protected by auth middleware (dating open, ngayon naka-protect na).
|--------------------------------------------------------------------------
*/

// Admin messaging is available to every admin role.
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president')->group(function () {
    Route::get('/admin/messages', [AdminPortalController::class, 'chatInbox'])
        ->name('admin.chat.inbox');

    // Legacy senior-chat API remains limited to its supported admin roles.
    Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin')->group(function () {
        Route::get('/admin/messages/api/list', [AdminPortalController::class, 'chatApiList'])
            ->name('admin.chat.api.list');
        Route::get('/admin/messages/api/seniors', [AdminPortalController::class, 'chatApiSeniors'])
            ->name('admin.chat.api.seniors');
        Route::post('/admin/messages/api/start', [AdminPortalController::class, 'chatApiStart'])
            ->name('admin.chat.api.start');
        Route::get('/admin/messages/api/{id}', [AdminPortalController::class, 'chatApiShow'])
            ->name('admin.chat.api.show');
        // Reading is separate from fetching; API clients must POST here to record a read receipt.
        Route::post('/admin/messages/api/{id}/read', [AdminPortalController::class, 'chatApiMarkRead'])
            ->name('admin.chat.api.read');
        Route::post('/admin/messages/api/{id}/reply', [AdminPortalController::class, 'chatApiReply'])
            ->name('admin.chat.api.reply');
    });

    Route::get('/admin/messages/compose', [AdminPortalController::class, 'chatCompose'])
        ->name('admin.chat.compose');
    Route::post('/admin/messages/compose', [AdminPortalController::class, 'chatComposeStore'])
        ->name('admin.chat.compose.store');

    Route::get('/admin/messages/{id}', [AdminPortalController::class, 'chatShow'])
        ->name('admin.chat.show');

    Route::post('/admin/messages/{id}/read', [AdminPortalController::class, 'markChatMessagesRead'])
        ->name('admin.chat.read');

    Route::post('/admin/messages/{id}/reply', [AdminPortalController::class, 'chatReply'])
        ->name('admin.chat.reply');
});

// Forms Library: printable forms for the admins (not LGU and Treasurer).
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president,mswdo_president')
    ->get('/admin/forms', [\App\Http\Controllers\FormsLibraryController::class, 'index'])
    ->name('admin.forms.library');
// One uploaded form: registration forms are public (seniors print them), others need an admin.
Route::get('/forms/{id}', [\App\Http\Controllers\FormsLibraryController::class, 'file'])->whereNumber('id')->name('forms.file');
// The System Admin uploads and keeps the printable forms.
Route::middleware('admin.role:system_admin')->prefix('admin/system/forms')->name('admin.system.forms')->group(function () {
    Route::get('/', [\App\Http\Controllers\FormsLibraryController::class, 'manage']);
    Route::post('/', [\App\Http\Controllers\FormsLibraryController::class, 'store'])->name('.store');
    Route::post('/{id}/update', [\App\Http\Controllers\FormsLibraryController::class, 'update'])->whereNumber('id')->name('.update');
    Route::post('/{id}/delete', [\App\Http\Controllers\FormsLibraryController::class, 'destroy'])->whereNumber('id')->name('.destroy');
});

// Every admin's own photo (profile box at the upper right).
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president,mswdo_president,lgu_admin,treasurer')->group(function () {
    Route::post('/admin/profile/photo', [\App\Http\Controllers\AdminProfilePhotoController::class, 'store'])->name('admin.profile.photo.store');
    Route::post('/admin/profile/photo/remove', [\App\Http\Controllers\AdminProfilePhotoController::class, 'destroy'])->name('admin.profile.photo.destroy');
    Route::get('/admin/profile/photo/{source}/{id}', [\App\Http\Controllers\AdminProfilePhotoController::class, 'show'])
        ->whereIn('source', ['admin', 'barangay'])->whereNumber('id')->name('admin.profile.photo.show');
});

// Search suggestions while an admin types (seniors by name or OSCA ID).
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president,mswdo_president,lgu_admin,treasurer')
    ->get('/admin/search/seniors', [\App\Http\Controllers\SearchSuggestController::class, 'seniors'])
    ->name('admin.search.seniors');

// Notifications are shared by every admin role, including MSWDO and LGU.
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president,mswdo_president,lgu_admin,treasurer')
    ->prefix('admin/notifications')
    ->name('admin.notifications.')
    ->group(function () {
        Route::get('/', [AdminNotificationController::class, 'index'])->name('index');
        Route::post('/mark-read', [AdminNotificationController::class, 'markAllRead'])->name('mark_read');
        Route::post('/mark-selected-read', [AdminNotificationController::class, 'markSelectedRead'])->name('mark_selected_read');
        Route::get('/{id}/open', [AdminNotificationController::class, 'open'])->whereNumber('id')->name('open');
        Route::post('/{id}/open', [AdminNotificationController::class, 'open'])->whereNumber('id')->name('mark_one_read');
    });


// The Barangay or Encoder confirms a senior's IP status.
Route::post('/seniors/{id}/ip-status', [\App\Http\Controllers\SeniorIpStatusController::class, 'update'])
    ->middleware('admin.role:barangay_admin,encoder')
    ->whereNumber('id')
    ->name('seniors.ip_status');

// The Barangay or Encoder records whether a senior has PhilHealth (after OSCA confirms it).
Route::post('/seniors/{id}/philhealth', [\App\Http\Controllers\SeniorPhilhealthController::class, 'update'])
    ->middleware('admin.role:barangay_admin,encoder')
    ->whereNumber('id')
    ->name('seniors.philhealth');

// Uploaded requirements of an application, laid out for printing by the admins who handle it.
Route::middleware('admin.role:head_admin,encoder,federation_president,barangay_admin')->group(function () {
    Route::get('/admin/applications/{id}/documents', [\App\Http\Controllers\ApplicationDocumentController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.applications.documents');
    Route::get('/admin/applications/{id}/documents/{index}', [\App\Http\Controllers\ApplicationDocumentController::class, 'file'])
        ->whereNumber(['id', 'index'])
        ->name('admin.applications.documents.file');
});

// Cover page description of a printed report, saved per report page.
Route::post('/admin/reports/cover', [\App\Http\Controllers\ReportCoverController::class, 'save'])
    ->middleware('admin.role:head_admin,encoder,staff,barangay_admin,system_admin,federation_president,mswdo_president,lgu_admin,treasurer')
    ->name('admin.reports.cover');

// Downloadable form of a service (signed-in seniors and admins; the controller checks).
Route::get('/services/{id}/form', [\App\Http\Controllers\ServiceFormController::class, 'download'])
    ->whereNumber('id')
    ->name('services.form');

// Every document in a senior's record (registration IDs too), on printable A4 pages.
Route::middleware('admin.role:head_admin,encoder,federation_president,barangay_admin,staff')->group(function () {
    Route::get('/admin/seniors/{id}/documents', [\App\Http\Controllers\SeniorDocumentController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.seniors.documents');
    Route::get('/admin/seniors/{id}/documents/{document}', [\App\Http\Controllers\SeniorDocumentController::class, 'file'])
        ->whereNumber(['id', 'document'])
        ->name('admin.seniors.documents.file');
});

// Personal files of seniors; the controller checks who may open each one.
Route::get('/files/{path}', [\App\Http\Controllers\SeniorFileController::class, 'show'])
    ->where('path', '.*')
    ->name('files.show');

// Check-up summaries and prescriptions of health referrals; the controller checks who may open each one.
Route::get('/health-referral-files/{fileId}', [\App\Http\Controllers\HealthReferralController::class, 'file'])
    ->whereNumber('fileId')
    ->name('health_referrals.file');

// Senior
Route::middleware('senior.auth')->group(function () {
    Route::post('/senior/health-referrals/{id}/updates', [\App\Http\Controllers\HealthReferralController::class, 'seniorUpdate'])
        ->whereNumber('id')
        ->name('senior.health_referrals.update');

    Route::get('/senior/messages', [SeniorPortalController::class, 'seniorChatIndex'])
        ->name('senior.chat.index');

    Route::post('/senior/assistant/send', [SeniorPortalController::class, 'assistantQuickReply'])
        ->name('senior.assistant.reply');

    Route::post('/senior/assistant/decision-support', [SeniorPortalController::class, 'assistantDecisionSupport'])
        ->name('senior.assistant.decision_support');

    Route::get('/senior/messages/compose', [SeniorPortalController::class, 'seniorChatCreate'])
        ->name('senior.chat.compose');

    Route::post('/senior/messages', [SeniorPortalController::class, 'seniorChatStore'])
        ->name('senior.chat.store');

    Route::get('/senior/messages/{id}', [SeniorPortalController::class, 'seniorChatShow'])
        ->name('senior.chat.show');

    Route::post('/senior/messages/{id}/read', [SeniorPortalController::class, 'markSeniorChatMessagesRead'])
        ->name('senior.chat.read');

    Route::post('/senior/messages/{id}/reply', [SeniorPortalController::class, 'seniorChatReply'])
        ->name('senior.chat.reply');
});


/*
|--------------------------------------------------------------------------
| Senior Citizen — Register / Login (Guest)
|--------------------------------------------------------------------------
*/

Route::get('/senior/register', [SeniorAccountClaimController::class, 'create'])
    ->middleware('portal.guest')
    ->name('senior.register');

// "May record na ako sa OSCA": OSCA ID + birthday, then review the record and create the account.
// New senior who prefers paper: print the Senior Registration Form and bring it to the Barangay or OSCA.
Route::get('/senior/register/printed', fn () => view('senior.register_printed', ['forms' => \App\Http\Controllers\FormsLibraryController::registrationForms()]))
    ->middleware('portal.guest')
    ->name('senior.register.printed');

Route::get('/senior/register/record', [\App\Http\Controllers\SeniorRecordClaimController::class, 'show'])
    ->middleware('portal.guest')
    ->name('senior.register.record');
Route::post('/senior/register/record', [\App\Http\Controllers\SeniorRecordClaimController::class, 'find'])
    ->middleware('throttle:10,1')
    ->name('senior.register.record.find');
Route::get('/senior/register/record/review', [\App\Http\Controllers\SeniorRecordClaimController::class, 'review'])
    ->middleware('portal.guest')
    ->name('senior.register.record.review');
Route::post('/senior/register/record/review', [\App\Http\Controllers\SeniorRecordClaimController::class, 'save'])
    ->middleware('throttle:5,1')
    ->name('senior.register.record.save');

Route::post('/senior/register', [SeniorAccountClaimController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('senior.register.submit');

Route::post('/senior/register/check-osca-id', [SeniorAccountClaimController::class, 'checkOscaId'])
    ->middleware('throttle:30,1')
    ->name('senior.register.check-osca-id');

Route::post('/senior/register/verify-reference', [SeniorAccountClaimController::class, 'verifyReference'])
    ->middleware('throttle:5,1')
    ->name('senior.register.verify-reference');

Route::get('/get-sitios/{barangay_id}', [SeniorRegisterController::class, 'getSitios'])
    ->name('get.sitios');

Route::get('/senior/login', [SeniorLoginController::class, 'showLoginForm'])
    ->middleware('portal.guest')
    ->name('senior.login.form');

Route::post('/senior/login', [SeniorLoginController::class, 'login'])
    ->name('senior.login');

Route::post('/senior/unlock-request', [SeniorLoginController::class, 'requestUnlock'])
    ->name('senior.unlock.request');

Route::get('/senior/forgot-password', [SeniorLoginController::class, 'showForgotPasswordForm'])
    ->middleware('portal.guest')
    ->name('senior.password.request');

Route::post('/senior/forgot-password', [SeniorLoginController::class, 'sendForgotPassword'])
    ->name('senior.password.email');

Route::post('/senior/logout', [SeniorLoginController::class, 'logout'])
    ->name('senior.logout');

// Senior portal language (English / Tagalog), chosen in the sidebar or on the sign-in page.
Route::post('/language', function (\Illuminate\Http\Request $request) {
    $locale = $request->input('locale');
    if (array_key_exists($locale, \App\Http\Middleware\SetPortalLocale::LOCALES)) {
        $request->session()->put('portal_locale', $locale);
    }
    return back();
})->name('portal.language');

Route::get('/senior/not_verified', function () {
    return view('senior.not_verified');
})->name('senior.not_verified');


/*
|--------------------------------------------------------------------------
| Senior Citizen Portal
| Requires senior session
|--------------------------------------------------------------------------
*/

Route::middleware('senior.auth')
    ->prefix('senior')
    ->name('senior.')
    ->group(function () {

    Route::get('/dashboard', [SeniorPortalController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/profile', [SeniorPortalController::class, 'profile'])
        ->name('profile');

    Route::get('/profile/edit', [SeniorPortalController::class, 'editProfileForm'])
        ->name('profile.edit');

    Route::post('/profile/documents', [SeniorPortalController::class, 'uploadDocument'])
        ->name('documents.upload');
    Route::post('/profile/edit', [SeniorPortalController::class, 'updateProfile'])
        ->name('profile.update');

    Route::get('/account-settings', [SeniorPortalController::class, 'accountSettings'])
        ->name('account.settings');

    Route::post('/account-settings/password', [SeniorPortalController::class, 'updateAccountPassword'])
        ->name('account.settings.password');

    Route::get('/announcements', [SeniorPortalController::class, 'announcements'])
        ->name('announcements');

    Route::match(['get', 'post'], '/services', [SeniorPortalController::class, 'services'])
        ->name('services');

    Route::post('/my-applications/{id}/requested-document', [\App\Http\Controllers\SeniorSelfServiceController::class, 'uploadRequestedDocument'])
        ->whereNumber('id')
        ->name('applications.upload_document');
    Route::get('/my-applications', [SeniorPortalController::class, 'myApplications'])
        ->name('my_applications');

    Route::get('/notifications', [SeniorPortalController::class, 'notifications'])
        ->name('notifications');

    Route::post('/notifications/mark-read', [SeniorPortalController::class, 'markNotificationsRead'])
        ->name('notifications.mark_read');

    Route::get('/about_osca', [SeniorPortalController::class, 'about_osca'])
        ->name('about_osca');

    Route::get('/status-history', [SeniorPortalController::class, 'statusHistory'])
        ->name('status_history');

    Route::get('/health-update', [SeniorPortalController::class, 'healthUpdateForm'])
        ->name('health_update');

    Route::post('/health-update', [SeniorPortalController::class, 'healthUpdateSubmit'])
        ->name('health_update.submit');

    Route::get('/health-profile', [HealthProfileController::class, 'showMine'])
        ->name('health_profile');

    Route::post('/health-profile', [HealthProfileController::class, 'updateMine'])
        ->name('health_profile.update');

    Route::post('/health-profile/check', [SeniorHealthCheckController::class, 'store'])
        ->name('health_profile.check');
});


/*
|--------------------------------------------------------------------------
| Admin Login (Guest)
| Shared by Head Admin, Encoder, Staff, Barangay Admin
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])
    ->middleware('portal.guest')
    ->name('admin.login');

Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->name('admin.login.submit');

Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
    ->name('admin.logout');


/*
|--------------------------------------------------------------------------
| Legacy Logout Routes
| Kept so existing links/buttons continue to work
|--------------------------------------------------------------------------
*/

Route::post('/logout', [AdminAuthController::class, 'logout'])
    ->name('logout');

Route::post('/head/logout', [AdminAuthController::class, 'logout'])
    ->name('head.logout');

Route::post('/encoder/logout', [AdminAuthController::class, 'logout'])
    ->name('encoder.logout');

Route::post('/staff/logout', [AdminAuthController::class, 'logout'])
    ->name('staff.logout');

Route::post('/barangay/logout', [AdminAuthController::class, 'logout'])
    ->name('barangay.logout');


/*
|--------------------------------------------------------------------------
| SYSTEM ADMIN (session role: system_admin)
|--------------------------------------------------------------------------
| Separate from Head Admin. Manages accounts of every role.
|--------------------------------------------------------------------------
*/

// Old Support Agent address: the help desk now belongs to the System Admin.
Route::redirect('/admin/support', '/admin/system/support');

// System Admin: help desk tickets and the overrides.
Route::middleware('admin.role:system_admin')
    ->prefix('admin/system/support')
    ->name('admin.system.support.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\SupportDeskController::class, 'index'])->name('index');
        Route::get('/tickets/{id}', [\App\Http\Controllers\SupportDeskController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/tickets/{id}/reply', [\App\Http\Controllers\SupportDeskController::class, 'reply'])->whereNumber('id')->name('reply');
        Route::post('/tickets/{id}/restore-access', [\App\Http\Controllers\SupportDeskController::class, 'restoreAccess'])->whereNumber('id')->name('restore');
        Route::post('/tickets/{id}/unlock', [\App\Http\Controllers\SupportDeskController::class, 'unlock'])->whereNumber('id')->name('unlock');
        Route::post('/tickets/{id}/reset-password', [\App\Http\Controllers\SupportDeskController::class, 'resetPassword'])->whereNumber('id')->name('reset_password');
        Route::post('/tickets/{id}/record', [\App\Http\Controllers\SupportDeskController::class, 'updateRecord'])->whereNumber('id')->name('record');
    });

Route::middleware('admin.role:system_admin')
    ->prefix('admin/system')
    ->name('admin.system.')
    ->group(function () {

    Route::get('/dashboard', [SystemAdminController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/osca-members', [SystemAdminController::class, 'oscaMembers'])
        ->name('osca_members');
    Route::get('/osca-members/archived', [SystemAdminController::class, 'archivedOscaMembers'])
        ->name('osca_members.archived');
    Route::post('/osca-members', [SystemAdminController::class, 'storeOscaMember'])
        ->name('osca_members.store');
    Route::post('/osca-members/{id}', [SystemAdminController::class, 'updateOscaMember'])
        ->name('osca_members.update');
    Route::post('/osca-members/{id}/archive', [SystemAdminController::class, 'archiveOscaMember'])
        ->name('osca_members.archive');
    Route::post('/osca-members/{id}/restore', [SystemAdminController::class, 'restoreOscaMember'])
        ->name('osca_members.restore');
    Route::post('/osca-members/barangays/{barangayId}/photo', [SystemAdminController::class, 'updateBarangayOscaMember'])
        ->name('osca_members.barangay.photo');
    // Manage Accounts
    Route::get('/accounts', [SystemAdminController::class, 'accountsIndex'])
        ->name('accounts');
    Route::get('/accounts/create', [SystemAdminController::class, 'createAccountForm'])
        ->name('accounts.create');
    Route::post('/accounts/store', [SystemAdminController::class, 'storeAccount'])
        ->name('accounts.store');
    Route::get('/barangay-officers', [AdminPortalController::class, 'systemBarangayOfficers'])
        ->name('barangay_officers');
    Route::get('/barangay-officers/archived', [AdminPortalController::class, 'systemArchivedBarangayOfficers'])
        ->name('barangay_officers.archived');
    Route::get('/barangay-officers/{id}/appoint', [AdminPortalController::class, 'appointBarangayAdmin'])
        ->name('barangay_officers.appoint');
    Route::post('/barangay-officers/{id}/appoint', [AdminPortalController::class, 'storeBarangayAdmin'])
        ->name('barangay_officers.store');
    Route::get('/accounts/{id}/edit', [SystemAdminController::class, 'editAccountForm'])
        ->name('accounts.edit');
    Route::post('/accounts/{id}/update', [SystemAdminController::class, 'updateAccount'])
        ->name('accounts.update');
    Route::get('/accounts/barangay-admin/{id}/edit', [SystemAdminController::class, 'editBarangayAdminAccount'])
        ->name('accounts.barangay_admin.edit');
    Route::post('/accounts/barangay-admin/{id}/update', [SystemAdminController::class, 'updateBarangayAdminAccount'])
        ->name('accounts.barangay_admin.update');
    Route::post('/accounts/{id}/toggle', [SystemAdminController::class, 'toggleAccountStatus'])
        ->name('accounts.toggle');
    Route::post('/accounts/{source}/{id}/unlock', [SystemAdminController::class, 'unlockAccount'])
        ->name('accounts.unlock');
    Route::get('/unlock-requests', [SystemAdminController::class, 'unlockRequests'])
        ->name('unlock_requests');
    Route::post('/unlock-requests/{id}/approve', [SystemAdminController::class, 'approveUnlockRequest'])
        ->name('unlock_requests.approve');
    Route::post('/unlock-requests/{id}/reject', [SystemAdminController::class, 'rejectUnlockRequest'])
        ->name('unlock_requests.reject');

    Route::post('/barangay-admin/{id}/activate', [SystemAdminController::class, 'activateBarangayAdmin'])
        ->name('barangay_admin.activate');
    Route::post('/barangay-admin/{id}/deactivate', [SystemAdminController::class, 'deactivateBarangayAdmin'])
        ->name('barangay_admin.deactivate');

    // Reset Password
    Route::get('/reset-password', [SystemAdminController::class, 'resetPasswordIndex'])
        ->name('reset_password');
    Route::post('/reset-password/{source}/{id}', [SystemAdminController::class, 'resetPassword'])
        ->name('reset_password.submit');

    // System Activity
    Route::get('/activity', [SystemAdminController::class, 'activityIndex'])
        ->name('activity');

    Route::get('/errors', [SystemAdminController::class, 'errorLog'])
        ->name('errors');
    Route::get('/health', [SystemAdminController::class, 'health'])
        ->name('health');

    // Settings & Maintenance
    Route::get('/settings', [SystemAdminController::class, 'settingsIndex'])
        ->name('settings');
    Route::post('/settings', [SystemAdminController::class, 'updateSettings'])
        ->name('settings.update');
    Route::post('/settings/smtp', [SystemAdminController::class, 'updateMailSettings'])
        ->name('settings.smtp.update');
    Route::post('/settings/smtp/test', [SystemAdminController::class, 'testMailSettings'])
        ->name('settings.smtp.test');
    Route::post('/settings/email-templates/{key}', [SystemAdminController::class, 'updateEmailTemplate'])
        ->where('key', '[a-z_]+')
        ->name('settings.email_templates.update');
    Route::get('/settings/email-templates/{key}/preview', [SystemAdminController::class, 'previewEmailTemplate'])
        ->where('key', '[a-z_]+')
        ->name('settings.email_templates.preview');
    Route::post('/settings/notifications', [SystemAdminController::class, 'updateNotificationSettings'])
        ->name('settings.notifications.update');
    Route::post('/settings/automation', [SystemAdminController::class, 'updateAutomationSettings'])
        ->name('settings.automation.update');
    Route::post('/settings/security', [SystemAdminController::class, 'updateSecuritySettings'])
        ->name('settings.security.update');
    Route::post('/settings/secure-uploads', [SystemAdminController::class, 'secureOldUploads'])
        ->name('settings.secure_uploads');
    Route::post('/settings/backup', [SystemAdminController::class, 'createDatabaseBackup'])
        ->name('settings.backup.create');
    Route::get('/settings/backup/{filename}', [SystemAdminController::class, 'downloadDatabaseBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('settings.backup.download');
});

Route::middleware('admin.role:mswdo_president')
    ->prefix('admin/mswdo')
    ->name('admin.mswdo.')
    ->group(function () {
        Route::get('/programs', [MswdoPresidentController::class, 'programs'])
            ->name('programs');
        Route::get('/outcomes', [MswdoPresidentController::class, 'outcomes'])
            ->name('outcomes');
        Route::get('/updates', [MswdoPresidentController::class, 'updates'])
            ->name('updates');
        Route::get('/announcements', [MswdoPresidentController::class, 'announcements'])
            ->name('announcements');
        Route::post('/announcements', [MswdoPresidentController::class, 'storeAnnouncement'])
            ->name('announcements.store');
        // Monitoring of the senior records and the masterlists (view only).
        Route::get('/seniors', [MswdoPresidentController::class, 'seniors'])->name('seniors');
        Route::get('/seniors/{id}', [MswdoPresidentController::class, 'showSenior'])->whereNumber('id')->name('seniors.show');
        Route::get('/masterlists', [MswdoPresidentController::class, 'masterlists'])->name('masterlists');
        Route::get('/masterlists/{id}/download', [MasterlistSubmissionController::class, 'download'])->whereNumber('id')->name('masterlists.download');

        Route::get('/reports', [MswdoPresidentController::class, 'reports'])
            ->name('reports');
        Route::get('/reports/{id}', [MswdoPresidentController::class, 'showReport'])
            ->whereNumber('id')
            ->name('reports.show');
        // Payout date of the quarterly pension rosters.
        Route::get('/pension-payouts', [\App\Http\Controllers\PensionPayoutController::class, 'index'])->name('payouts');
        Route::post('/pension-payouts/{batchId}', [\App\Http\Controllers\PensionPayoutController::class, 'propose'])->whereNumber('batchId')->name('payouts.propose');
        Route::post('/pension-payouts/{batchId}/accept', [\App\Http\Controllers\PensionPayoutController::class, 'accept'])->whereNumber('batchId')->name('payouts.accept');
    });

// Treasurer's Office: payroll and funds of the pension payouts.
Route::middleware('admin.role:treasurer')
    ->prefix('admin/treasurer')
    ->name('admin.treasurer.')
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\TreasurerController::class, 'index'])->name('index');
        Route::get('/payroll/{releaseId}', [\App\Http\Controllers\TreasurerController::class, 'payroll'])->whereNumber('releaseId')->name('payroll');
        Route::post('/payroll/{releaseId}/funds-released', [\App\Http\Controllers\TreasurerController::class, 'releaseFunds'])->whereNumber('releaseId')->name('release_funds');
    });

Route::middleware('admin.role:federation_president')
    ->prefix('admin/federation')
    ->name('admin.federation.')
    ->group(function () {
        Route::get('/dashboard', [FederationPresidentController::class, 'dashboard'])
            ->name('dashboard');
        Route::get('/barangay-archive-reports', [FederationPresidentController::class, 'barangayArchiveReports'])
            ->name('archive_reports');
        Route::post('/barangay-archive-reports/{reportId}/forward', [FederationPresidentController::class, 'forwardArchiveReport'])
            ->whereNumber('reportId')
            ->name('archive_reports.forward');
        Route::get('/reports', [FederationPresidentController::class, 'reports'])
            ->name('reports');
        Route::get('/broadcasts', [FederationPresidentController::class, 'broadcasts'])
            ->name('broadcasts');
        Route::post('/broadcasts', [FederationPresidentController::class, 'sendBroadcast'])
            ->name('broadcasts.store');
        Route::post('/broadcasts/{id}/minutes', [FederationPresidentController::class, 'saveBroadcastMinutes'])
            ->whereNumber('id')
            ->name('broadcasts.minutes');
        Route::get('/announcements', [FederationPresidentController::class, 'announcements'])
            ->name('announcements');
        Route::get('/events', [FederationPresidentController::class, 'events'])
            ->name('events');
        Route::get('/pension-releases', [FederationPresidentController::class, 'pensionReleases'])
            ->name('pension_releases');
        Route::post('/pension-releases/{releaseId}/distribute', [FederationPresidentController::class, 'distributePensionRelease'])
            ->whereNumber('releaseId')
            ->name('pension_releases.distribute');
        Route::post('/events/{eventId}/forward', [FederationPresidentController::class, 'forwardEventToBarangays'])
            ->whereNumber('eventId')
            ->name('events.forward');
        Route::get('/senior-id-handoffs', [SeniorIdHandoffController::class, 'federationHandoffs'])
            ->name('id_handoffs');

        Route::get('/service-applications', [FederationPresidentController::class, 'serviceApplicationsIndex'])
            ->name('service_applications.index');
        Route::get('/service-applications/{id}', [FederationPresidentController::class, 'serviceApplicationShow'])
            ->whereNumber('id')
            ->name('service_applications.show');
        Route::get('/service-applications/{id}/requirement-file', [FederationPresidentController::class, 'downloadServiceApplicationDocument'])
            ->whereNumber('id')
            ->name('service_applications.requirement_file');
        Route::post('/service-applications/{id}/request-document', [\App\Http\Controllers\SeniorSelfServiceController::class, 'requestDocument'])
            ->whereNumber('id')
            ->name('service_applications.request_document');
        Route::post('/service-applications/bulk-advance', [FederationPresidentController::class, 'bulkAdvanceApplications'])
            ->name('service_applications.bulk_advance');
        Route::post('/service-applications/{id}/receive', [FederationPresidentController::class, 'markApplicationReceived'])
            ->whereNumber('id')
            ->name('service_applications.receive');
        Route::post('/service-applications/{id}/reject', [FederationPresidentController::class, 'rejectApplication'])
            ->whereNumber('id')
            ->name('service_applications.reject');
        Route::post('/service-applications/{id}/forward', [FederationPresidentController::class, 'forwardApplicationToMayor'])
            ->whereNumber('id')
            ->name('service_applications.forward');
        Route::post('/service-applications/{id}/at-mayors-office', [FederationPresidentController::class, 'markApplicationAtMayorsOffice'])
            ->whereNumber('id')
            ->name('service_applications.at_mayors_office');
        Route::post('/service-applications/{id}/ready-for-pickup', [FederationPresidentController::class, 'markApplicationReadyForPickup'])
            ->whereNumber('id')
            ->name('service_applications.ready_for_pickup');
        Route::post('/service-applications/{id}/claimed', [FederationPresidentController::class, 'markApplicationClaimed'])
            ->whereNumber('id')
            ->name('service_applications.claimed');
        Route::post('/service-applications/{id}/resend-update', [FederationPresidentController::class, 'resendApplicationUpdate'])
            ->whereNumber('id')
            ->name('service_applications.resend_update');

        Route::get('/pension-no-show-schedules', [PensionNoShowScheduleController::class, 'federationIndex'])
            ->name('pension_no_show_schedules');
        Route::post('/pension-no-show-schedules/{scheduleId}/notify-barangays', [PensionNoShowScheduleController::class, 'notifyBarangays'])
            ->whereNumber('scheduleId')
            ->name('pension_no_show_schedules.notify_barangays');
        Route::post('/pension-no-show-schedules/{scheduleId}/consolidate', [PensionNoShowScheduleController::class, 'consolidateReports'])
            ->whereNumber('scheduleId')
            ->name('pension_no_show_schedules.consolidate');
    });


/*
|--------------------------------------------------------------------------
| HEAD ADMIN (session role: head_admin)
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:head_admin')->group(function () {

    // Dashboard
    Route::get('/head_admin/dashboard', [AdminPortalController::class, 'headDashboard'])
        ->name('admin.head.dashboard');

    // Masterlist submissions to the LGU (monitoring only)
    Route::get('/head_admin/masterlist-submissions', [MasterlistSubmissionController::class, 'headIndex'])
        ->name('admin.head.masterlists');
    Route::get('/head_admin/masterlist-submissions/{id}', [MasterlistSubmissionController::class, 'headShow'])
        ->whereNumber('id')
        ->name('admin.head.masterlists.show');
    Route::get('/head_admin/masterlist-submissions/{id}/download', [MasterlistSubmissionController::class, 'download'])
        ->whereNumber('id')
        ->name('admin.head.masterlists.download');


    // Senior Citizen Management
    Route::get('/head_admin/seniors', [AdminPortalController::class, 'headSeniors'])
        ->name('admin.head.seniors');
    Route::get('/head_admin/senior-id-issuance', [SeniorIdHandoffController::class, 'pendingIssuance'])
        ->name('admin.head.senior_id_issuance');
    Route::post('/head_admin/seniors/{seniorId}/issue-id', [SeniorIdHandoffController::class, 'issueId'])
        ->whereNumber('seniorId')
        ->name('admin.head.seniors.issue_id');
    Route::post('/head_admin/seniors/{seniorId}/id-ready-for-pickup', [SeniorIdHandoffController::class, 'markReadyForPickup'])
        ->whereNumber('seniorId')
        ->name('admin.head.seniors.id_ready');

    Route::get('/admin/seniors/{id}', [AdminPortalController::class, 'showSenior'])
        ->name('admin.seniors.show');

    Route::get('/head_admin/archive-requests', [HeadArchiveRequestController::class, 'index'])
        ->name('admin.head.archive_requests');
    Route::get('/head_admin/pension-no-show-schedules', [PensionNoShowScheduleController::class, 'headIndex'])
        ->name('admin.head.pension_no_show_schedules');
    Route::post('/head_admin/pension-releases/{releaseId}/review', [PensionNoShowScheduleController::class, 'reviewReleaseReport'])
        ->whereNumber('releaseId')
        ->name('admin.head.pension_releases.review');
    Route::post('/head_admin/pension-releases/{releaseId}/submit-to-lgu', [PensionNoShowScheduleController::class, 'submitReleaseReportToLgu'])
        ->whereNumber('releaseId')
        ->name('admin.head.pension_releases.submit_to_lgu');
    Route::post('/head_admin/allowances/{id}/end', [AdminPortalController::class, 'endAllowanceRelease'])
        ->whereNumber('id')
        ->name('admin.head.allowances.end');
    Route::post('/head_admin/pension-roster-imports/{id}/return', [AdminPortalController::class, 'returnSocialPensionRoster'])
        ->whereNumber('id')
        ->name('admin.head.allowances.pension_roster.return');
    Route::post('/head_admin/pension-no-show-schedules/{scheduleId}/review', [PensionNoShowScheduleController::class, 'reviewConsolidation'])
        ->whereNumber('scheduleId')
        ->name('admin.head.pension_no_show_schedules.review');
    Route::post('/head_admin/pension-no-show-schedules/{scheduleId}/submit-to-lgu', [PensionNoShowScheduleController::class, 'submitToLgu'])
        ->whereNumber('scheduleId')
        ->name('admin.head.pension_no_show_schedules.submit_to_lgu');
    Route::get('/head_admin/pension-no-show-schedules/{scheduleId}/print-report', [PensionNoShowScheduleController::class, 'printConsolidatedReport'])
        ->whereNumber('scheduleId')
        ->name('admin.head.pension_no_show_schedules.print_report');

    // Admin Accounts
    Route::get('/head_admin/accounts', [AdminPortalController::class, 'accountsIndex'])
        ->name('admin.head.accounts');

    Route::get('/head_admin/accounts/create', [AdminPortalController::class, 'createAccountForm'])
        ->name('admin.head.accounts.create');

    Route::post('/head_admin/accounts/store', [AdminPortalController::class, 'storeAccount'])
        ->name('admin.head.accounts.store');

    Route::post('/head_admin/accounts/{id}/toggle', [AdminPortalController::class, 'toggleAccountStatus'])
        ->name('admin.head.accounts.toggle');

    Route::post('/head_admin/accounts/{id}/reset-password', [AdminPortalController::class, 'resetAccountPassword'])
        ->name('admin.head.accounts.reset_password');

    Route::post('/head_admin/accounts/{id}/staff-access', [AdminPortalController::class, 'updateStaffAccess'])
        ->whereNumber('id')
        ->name('admin.head.accounts.staff_access');

    // Barangay Admin Management
    Route::get('/head_admin/barangay_admins', [AdminPortalController::class, 'barangayAdmins'])
        ->name('admin.head.barangay_admin');
    Route::get('/head_admin/barangay_admins/archived', [AdminPortalController::class, 'archivedBarangayAdmins'])
        ->name('admin.head.barangay_admin.archived');

    Route::get('/admin/barangay_admins/{id}/edit', [AdminPortalController::class, 'editBarangayAdmin'])
        ->name('admin.barangay_admin.edit');

    Route::post('/admin/barangay_admins/{id}/update', [AdminPortalController::class, 'updateBarangayAdmin'])
        ->name('admin.barangay_admin.update');

    Route::post('/admin/barangay_admins/{id}/reset-password', [AdminPortalController::class, 'resetPasswordBarangayAdmin'])
        ->name('admin.barangay_admin.reset');

    Route::post('/admin/barangay_admins/{id}/activate', [AdminPortalController::class, 'activateBarangayAdmin'])
        ->name('admin.barangay_admin.activate');

    Route::post('/admin/barangay_admins/{id}/deactivate', [AdminPortalController::class, 'deactivateBarangayAdmin'])
        ->name('admin.barangay_admin.deactivate');

    Route::get('/admin/barangay_admins/{id}/appoint', [AdminPortalController::class, 'appointBarangayAdmin'])
        ->name('admin.barangay_admin.appoint');

    Route::post('/admin/barangay_admins/{id}/store', [AdminPortalController::class, 'storeBarangayAdmin'])
        ->name('admin.barangay_admin.store');

    // Services
    Route::get('/head_admin/services', [AdminPortalController::class, 'servicesIndex'])
        ->name('admin.head.services');

    Route::post('/admin/services/store', [\App\Http\Controllers\ServiceSetupController::class, 'storeService'])
        ->name('admin.services.store');

    Route::post('/admin/services/{id}/status', [AdminPortalController::class, 'updateServiceStatus'])
        ->name('admin.services.updateStatus');
    // Service setup: classification > sub-class > service (pop-ups on the Services page).
    Route::post('/admin/services/{id}/update', [\App\Http\Controllers\ServiceSetupController::class, 'updateService'])->whereNumber('id')->name('admin.services.update');
    Route::post('/admin/services/{id}/delete', [\App\Http\Controllers\ServiceSetupController::class, 'destroyService'])->whereNumber('id')->name('admin.services.destroy');
    Route::post('/admin/service-classes', [\App\Http\Controllers\ServiceSetupController::class, 'storeClass'])->name('admin.services.classes.store');
    Route::post('/admin/service-classes/{id}/update', [\App\Http\Controllers\ServiceSetupController::class, 'updateClass'])->whereNumber('id')->name('admin.services.classes.update');
    Route::post('/admin/service-classes/{id}/delete', [\App\Http\Controllers\ServiceSetupController::class, 'destroyClass'])->whereNumber('id')->name('admin.services.classes.destroy');
    Route::post('/admin/service-classes/{classId}/subclasses', [\App\Http\Controllers\ServiceSetupController::class, 'storeSubclass'])->whereNumber('classId')->name('admin.services.subclasses.store');
    Route::post('/admin/service-subclasses/{id}/update', [\App\Http\Controllers\ServiceSetupController::class, 'updateSubclass'])->whereNumber('id')->name('admin.services.subclasses.update');
    Route::post('/admin/service-subclasses/{id}/delete', [\App\Http\Controllers\ServiceSetupController::class, 'destroySubclass'])->whereNumber('id')->name('admin.services.subclasses.destroy');

    // Events
    Route::get('/head_admin/events', [AdminPortalController::class, 'events'])
        ->name('admin.head.events');

    Route::post('/head_admin/{kind}/bulk-review', [AdminPortalController::class, 'bulkReviewContent'])
        ->whereIn('kind', ['announcements', 'events'])
        ->name('admin.head.content.bulk_review');
    Route::post('/head_admin/events/{id}/approve', [AdminPortalController::class, 'approveEvent'])
        ->name('admin.head.events.approve');
    Route::post('/head_admin/events/{id}/reject', [AdminPortalController::class, 'rejectEvent'])
        ->name('admin.head.events.reject');

    Route::get('/admin/events/{id}/view', [AdminPortalController::class, 'editEvent'])
        ->name('admin.events.view');

    Route::get('/admin/events/{id}/participants', [AdminPortalController::class, 'viewParticipants'])
        ->name('admin.events.participants');

    // Allowances
    Route::get('/head_admin/allowances', [AdminPortalController::class, 'allowances'])
        ->name('admin.head.allowances');

    Route::get('/admin/allowances/create', [AdminPortalController::class, 'createAllowance'])
        ->name('admin.head.allowances.create');

    Route::post('/admin/allowances/social-pension-roster/{id}/release', [AdminPortalController::class, 'scheduleSocialPensionRelease'])
        ->whereNumber('id')
        ->name('admin.head.allowances.pension_roster.release');

    Route::post('/admin/allowances/store', [AdminPortalController::class, 'storeAllowance'])
        ->name('admin.head.allowances.store');

    Route::get('/admin/allowances/release/{id}', [AdminPortalController::class, 'viewAllowanceRelease'])
        ->name('admin.head.allowances.view');

    Route::get('/admin/allowances/release/{id}/print', [AdminPortalController::class, 'printAllowanceRelease'])
        ->name('admin.head.allowances.print_release');

    Route::get('/admin/allowances/{id}/print', [AdminPortalController::class, 'printAllowance'])
        ->name('admin.head.allowances.print');


    // Announcements
    Route::get('/head_admin/announcements', [AdminPortalController::class, 'announcements'])
        ->name('admin.head.announcements');
    Route::post('/head_admin/announcements/store', [AdminPortalController::class, 'storeAnnouncement'])
        ->name('admin.head.announcements.store');

    Route::post('/head_admin/announcements/{id}/approve', [AdminPortalController::class, 'approveAnnouncement'])
        ->name('admin.head.announcements.approve');
    Route::post('/head_admin/announcements/{id}/reject', [AdminPortalController::class, 'rejectAnnouncement'])
        ->name('admin.head.announcements.reject');

    Route::get('/admin/announcements/{id}/view', [AdminPortalController::class, 'editAnnouncement'])
        ->name('admin.announcements.view');

    // Reports
    Route::get('/head_admin/archived-records', [AdminPortalController::class, 'archivedRecords'])
        ->name('admin.head.archived');

    Route::get('/admin/head/reports', [AdminPortalController::class, 'reports'])
        ->name('admin.head.reports');

    // Decision Support System
    Route::get('/head_admin/beneficiary-ranking', [AdminPortalController::class, 'beneficiaryRanking'])
        ->name('admin.head.beneficiary_ranking');
    Route::post('/head_admin/beneficiary-ranking/refresh', [AdminPortalController::class, 'refreshDssRanking'])
        ->name('admin.head.beneficiary_ranking.refresh');
    Route::get('/head_admin/dss-policy', [AdminPortalController::class, 'dssPolicy'])
        ->name('admin.head.dss_policy');
    Route::post('/head_admin/dss-policy/approve', [AdminPortalController::class, 'approveDssPolicy'])
        ->name('admin.head.dss_policy.approve');
    Route::get('/head_admin/dss-reports', [AdminPortalController::class, 'dssReports'])
        ->name('admin.head.dss_reports');

    Route::get('/admin/reports/seniors', [AdminPortalController::class, 'reportSeniors'])
        ->name('admin.reports.seniors');

    Route::get('/admin/reports/attendance', [AdminPortalController::class, 'reportAttendance'])
        ->name('admin.reports.attendance');

    Route::get('/admin/reports/allowances', [AdminPortalController::class, 'reportAllowances'])
        ->name('admin.reports.allowances');

    Route::get('/admin/reports/claimed', [AdminPortalController::class, 'reportClaimed'])
        ->name('admin.reports.claimed');

    Route::get('/admin/reports/monthly', [AdminPortalController::class, 'reportMonthly'])
        ->name('admin.reports.monthly');

    Route::get('/admin/reports/incentives', [\App\Http\Controllers\AdminIncentiveController::class, 'index'])
        ->name('admin.reports.incentives');
    Route::get('/admin/reports/incentives/list', [\App\Http\Controllers\AdminIncentiveController::class, 'printList'])
        ->name('admin.reports.incentives.list');
    Route::post('/admin/reports/incentives/endorse', [\App\Http\Controllers\AdminIncentiveController::class, 'endorse'])
        ->name('admin.reports.incentives.endorse');
    Route::post('/admin/reports/incentives/schedule', [\App\Http\Controllers\AdminIncentiveController::class, 'schedule'])
        ->name('admin.reports.incentives.schedule');
    Route::get('/admin/reports/incentives/{application}/file', [\App\Http\Controllers\AdminIncentiveController::class, 'file'])
        ->whereNumber('application')
        ->name('admin.reports.incentives.file');
    Route::post('/admin/reports/incentives/{application}/verify', [\App\Http\Controllers\AdminIncentiveController::class, 'verify'])
        ->whereNumber('application')
        ->name('admin.reports.incentives.verify');
    Route::post('/admin/reports/incentives/{application}/reject', [\App\Http\Controllers\AdminIncentiveController::class, 'reject'])
        ->whereNumber('application')
        ->name('admin.reports.incentives.reject');
    Route::post('/admin/reports/incentives/{application}/claim', [\App\Http\Controllers\AdminIncentiveController::class, 'recordClaim'])
        ->whereNumber('application')
        ->name('admin.reports.incentives.claim');
    Route::post('/admin/reports/incentives/senior/{senior}/already-claimed', [\App\Http\Controllers\AdminIncentiveController::class, 'recordPastClaim'])
        ->whereNumber('senior')
        ->name('admin.reports.incentives.record');
    // Older notifications still link here.
    Route::redirect('/admin/reports/birthdays', '/admin/reports/incentives');

    Route::get('/admin/reports/barangay', [AdminPortalController::class, 'reportBarangay'])
        ->name('admin.reports.barangay');

    Route::get('/admin/reports/services', [AdminPortalController::class, 'reportServices'])
        ->name('admin.reports.services');

    Route::get('/admin/reports/health', [AdminPortalController::class, 'reportHealth'])
        ->name('admin.reports.health');
    Route::get('/admin/reports/health/{senior}/letter', [AdminPortalController::class, 'healthLetter'])
        ->whereNumber('senior')
        ->name('admin.reports.health.letter');
    Route::post('/admin/reports/health/{senior}/referral', [\App\Http\Controllers\HealthReferralController::class, 'issue'])
        ->whereNumber('senior')
        ->name('admin.reports.health.referral');
    Route::get('/admin/health-referrals', [\App\Http\Controllers\HealthReferralController::class, 'adminIndex'])
        ->name('admin.health_referrals.index');
    Route::get('/admin/health-referrals/{id}', [\App\Http\Controllers\HealthReferralController::class, 'adminShow'])
        ->whereNumber('id')
        ->name('admin.health_referrals.show');

    Route::get('/admin/reports/pdf/{id}', [AdminPortalController::class, 'reportPdf'])
        ->name('admin.reports.pdf');
});

Route::middleware('admin.role:head_admin,encoder')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/senior-account-claims', [SeniorAccountClaimController::class, 'index'])
            ->name('senior_account_claims.index');

        Route::get('/seniors/{seniorId}/health-profile', [HealthProfileController::class, 'showForAdmin'])
            ->name('health-profile.show');

        Route::post('/seniors/{seniorId}/health-profile', [HealthProfileController::class, 'updateForAdmin'])
            ->name('health-profile.update');
    });

/*
|--------------------------------------------------------------------------
| ENCODER (session role: encoder)
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:encoder')
    ->prefix('admin/encoder')
    ->group(function () {

    // Scheduled reports of the office
    Route::get('/reports-to-submit', [\App\Http\Controllers\ReportCalendarController::class, 'index'])
        ->name('admin.encoder.report_calendar');
    Route::post('/reports-to-submit', [\App\Http\Controllers\ReportCalendarController::class, 'store'])
        ->name('admin.encoder.report_calendar.store');
    Route::delete('/reports-to-submit/{id}', [\App\Http\Controllers\ReportCalendarController::class, 'destroy'])
        ->whereNumber('id')
        ->name('admin.encoder.report_calendar.destroy');
    Route::get('/reports-to-submit/{id}/copy', [\App\Http\Controllers\ReportCalendarController::class, 'download'])
        ->whereNumber('id')
        ->name('admin.encoder.report_calendar.download');
    Route::get('/reports-to-submit/incentive-list', [\App\Http\Controllers\AdminIncentiveController::class, 'printList'])
        ->name('admin.encoder.report_calendar.incentive_list');

    // Masterlist submissions to the LGU
    // Contact details changes requested by seniors.
    Route::get('/profile-changes', [\App\Http\Controllers\SeniorSelfServiceController::class, 'index'])
        ->name('admin.encoder.profile_changes');
    Route::post('/profile-changes/{id}/approve', [\App\Http\Controllers\SeniorSelfServiceController::class, 'approve'])
        ->whereNumber('id')
        ->name('admin.encoder.profile_changes.approve');
    Route::post('/profile-changes/{id}/reject', [\App\Http\Controllers\SeniorSelfServiceController::class, 'reject'])
        ->whereNumber('id')
        ->name('admin.encoder.profile_changes.reject');

    // Barangay death / transfer / restore reports: the Encoder implements them.
    Route::get('/archive-requests', [HeadArchiveRequestController::class, 'index'])
        ->name('admin.encoder.archive_requests');
    Route::post('/archive-requests/{requestId}/approve', [HeadArchiveRequestController::class, 'approve'])
        ->whereNumber('requestId')
        ->name('admin.encoder.archive_requests.approve');
    Route::post('/archive-requests/{requestId}/reject', [HeadArchiveRequestController::class, 'reject'])
        ->whereNumber('requestId')
        ->name('admin.encoder.archive_requests.reject');
    Route::get('/masterlist-submissions', [MasterlistSubmissionController::class, 'encoderIndex'])
        ->name('admin.encoder.masterlists');
    Route::get('/masterlist-submissions/check', [MasterlistSubmissionController::class, 'encoderCheck'])
        ->name('admin.encoder.masterlists.check');
    Route::post('/masterlist-submissions', [MasterlistSubmissionController::class, 'store'])
        ->name('admin.encoder.masterlists.store');
    Route::get('/masterlist-submissions/{id}', [MasterlistSubmissionController::class, 'encoderShow'])
        ->whereNumber('id')
        ->name('admin.encoder.masterlists.show');
    Route::get('/masterlist-submissions/{id}/download', [MasterlistSubmissionController::class, 'download'])
        ->whereNumber('id')
        ->name('admin.encoder.masterlists.download');

    // Dashboard
    Route::get('/dashboard', [EncoderController::class, 'dashboard'])
        ->name('admin.encoder.dashboard');

    // Senior Citizen Management
    Route::get('/senior_management/senior-citizen-management', [EncoderController::class, 'seniorCitizenManagement'])
        ->name('admin.encoder.senior_management.senior_citizen_management');
    Route::get('/senior_management/application/{id}', [EncoderController::class, 'applicationShow'])
        ->name('admin.encoder.senior_management.application.show');
    Route::get('/admin/encoder/senior_management/application/{id}', function (string $id) {
        return redirect()->route('admin.encoder.senior_management.application.show', $id);
    });

    Route::get('/senior_management/register', [EncoderController::class, 'registerSenior'])
        ->name('admin.encoder.senior_management.register');

    Route::get('/senior_management/bulk-import', [EncoderController::class, 'bulkImportForm'])
        ->name('admin.encoder.senior_management.bulk.import');

    Route::get('/senior_management/bulk-import/template', [EncoderController::class, 'downloadBulkImportTemplate'])
        ->name('admin.encoder.senior_management.bulk.template');

    Route::post('/senior_management/bulk-import', [EncoderController::class, 'bulkImport'])
        ->name('admin.encoder.senior_management.bulk.import.submit');

    Route::post('/senior_management/register', [EncoderController::class, 'storeSenior'])
        ->name('admin.encoder.senior_management.register.submit');

    Route::get('/senior_management/encode-info', [EncoderController::class, 'encodeSeniorInfo'])
        ->name('admin.encoder.senior_management.encode.info');

    Route::get('/senior_management/upload-documents', [EncoderController::class, 'uploadDocuments'])
        ->name('admin.encoder.senior_management.upload.documents');

    Route::post('/senior_management/upload-documents/{id}', [EncoderController::class, 'uploadDocumentsSubmit'])
        ->name('admin.encoder.senior_management.upload.documents.submit');

    Route::get('/senior_management/update-status', function () {
        return redirect()->route('admin.encoder.senior_management.search.records');
    })
        ->name('admin.encoder.senior_management.update.status');

    Route::post('/senior_management/application/{id}/social-pension-assessment', [EncoderController::class, 'updateSocialPensionAssessment'])
        ->name('admin.encoder.senior_management.social_pension_assessment.update');

    Route::post('/senior_management/application/{id}/clear-osca-duplicate', [EncoderController::class, 'clearOscaDuplicate'])
        ->whereNumber('id')
        ->name('admin.encoder.senior_management.clear_osca_duplicate');

    Route::get('/senior_management/edit-pending/{id}', [EncoderController::class, 'editPendingForm'])
        ->name('admin.encoder.senior_management.edit.pending.form');

    Route::post('/senior_management/edit-pending/{id}', [EncoderController::class, 'editPendingSubmit'])
        ->name('admin.encoder.senior_management.edit.pending.submit');

    Route::get('/senior_management/search-records', [EncoderController::class, 'searchRecords'])
        ->name('admin.encoder.senior_management.search.records');

    Route::get('/senior_management/search-records/print', [EncoderController::class, 'printRecords'])
        ->name('admin.encoder.senior_management.search.records.print');

    Route::get('/senior_management/senior/{id}', [EncoderController::class, 'showSenior'])
        ->name('admin.encoder.senior_management.show');

    // Reports
    Route::get('/reports/registration', [EncoderController::class, 'registrationReport'])
        ->name('admin.encoder.reports.registration');

    Route::get('/reports/senior-list', [EncoderController::class, 'seniorListReport'])
        ->name('admin.encoder.reports.senior.list');

    Route::post('/reports/senior-list/send', [EncoderController::class, 'sendSeniorListReport'])
        ->name('admin.encoder.reports.senior.list.send');

    Route::get('/reports/daily-registration', [EncoderController::class, 'dailyRegistrationReport'])
        ->name('admin.encoder.reports.daily.registration');

    Route::get('/reports/{reportType}/print', [EncoderController::class, 'printReport'])
        ->whereIn('reportType', ['registration', 'senior-list', 'daily-registration'])
        ->name('admin.encoder.reports.print');

    // Announcements
    Route::get('/announcements', [EncoderController::class, 'announcements'])
        ->name('admin.encoder.announcements');
    Route::get('/archived-records', [EncoderController::class, 'archivedRecords'])
        ->name('admin.encoder.archived');
    Route::post('/announcements/store', [EncoderController::class, 'storeAnnouncement'])
        ->name('admin.encoder.announcements.store');
    Route::post('/announcements/{id}/archive', [EncoderController::class, 'archiveAnnouncement'])
        ->name('admin.encoder.announcements.archive');

    // Events
    Route::get('/events', [EncoderController::class, 'events'])
        ->name('admin.encoder.events');
    Route::post('/events/store', [EncoderController::class, 'storeEvent'])
        ->name('admin.encoder.events.store');
    Route::post('/events/{id}/delete', [EncoderController::class, 'deleteEvent'])
        ->name('admin.encoder.events.delete');

    // Allowances
    Route::get('/allowances', [EncoderController::class, 'allowances'])
        ->name('admin.encoder.allowances');
});

Route::middleware('admin.role:lgu_admin')
    ->prefix('admin/lgu')
    ->name('admin.lgu.')
    ->group(function () {
        Route::get('/rosters', [LguRosterController::class, 'index'])->name('rosters');
        Route::get('/osca-reports', [\App\Http\Controllers\ReportCalendarController::class, 'lguIndex'])->name('osca_reports');
        Route::post('/osca-reports/{id}/receive', [\App\Http\Controllers\ReportCalendarController::class, 'lguReceive'])->whereNumber('id')->name('osca_reports.receive');
        Route::get('/osca-reports/{id}/download', [\App\Http\Controllers\ReportCalendarController::class, 'lguDownload'])->whereNumber('id')->name('osca_reports.download');
        Route::get('/masterlists', [MasterlistSubmissionController::class, 'lguIndex'])->name('masterlists');
        Route::get('/masterlists/{id}', [MasterlistSubmissionController::class, 'lguShow'])->whereNumber('id')->name('masterlists.show');
        Route::post('/masterlists/{id}/review', [MasterlistSubmissionController::class, 'review'])->whereNumber('id')->name('masterlists.review');
        Route::get('/masterlists/{id}/download', [MasterlistSubmissionController::class, 'download'])->whereNumber('id')->name('masterlists.download');
        Route::get('/rosters/template', [LguRosterController::class, 'downloadTemplate'])->name('rosters.template');
        Route::post('/rosters', [LguRosterController::class, 'upload'])->name('rosters.upload');
        Route::post('/rosters/{batchId}/entries/{entryId}', [LguRosterController::class, 'updateEntry'])
            ->whereNumber(['batchId', 'entryId'])
            ->name('rosters.entries.update');
        Route::post('/rosters/{batchId}/submit', [LguRosterController::class, 'submit'])
            ->whereNumber('batchId')
            ->name('rosters.submit');
        Route::get('/pension-reports', [LguRosterController::class, 'pensionReports'])
            ->name('pension_reports');
        Route::get('/pension-payouts', [\App\Http\Controllers\PensionPayoutController::class, 'index'])->name('payouts');
        Route::post('/pension-payouts/{batchId}', [\App\Http\Controllers\PensionPayoutController::class, 'propose'])->whereNumber('batchId')->name('payouts.propose');
        Route::post('/pension-payouts/{batchId}/accept', [\App\Http\Controllers\PensionPayoutController::class, 'accept'])->whereNumber('batchId')->name('payouts.accept');
        Route::post('/pension-reports/no-show-schedules', [PensionNoShowScheduleController::class, 'create'])
            ->name('pension_no_show_schedules.create');
        Route::get('/pension-reports/{releaseId}/pdf', [LguRosterController::class, 'printPensionReport'])
            ->whereNumber('releaseId')
            ->name('pension_reports.pdf');
    });


/*
|--------------------------------------------------------------------------
| STAFF (session role: staff)
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:staff')
    ->prefix('staff')
    ->group(function () {

    Route::get('/dashboard', [StaffController::class, 'dashboard'])
        ->name('staff.dashboard');

    // Event Management (view only)
    Route::get('/events', [StaffController::class, 'events'])
        ->name('staff.events');

    Route::get('/events/{id}/participants', [StaffController::class, 'viewParticipants'])
        ->name('staff.events.participants');

    Route::post('/events/{id}/end', [StaffController::class, 'endEvent'])
        ->name('staff.events.end');

    Route::post('/events/{id}/photo', [StaffController::class, 'uploadEventPhoto'])
        ->name('staff.events.photo');

    Route::get('/announcements', [StaffController::class, 'announcements'])
        ->name('staff.announcements');

    // Messages / Chat
    Route::get('/messages', [StaffController::class, 'chatInbox'])
        ->name('staff.messages');

    Route::get('/messages/compose', [StaffController::class, 'chatCompose'])
        ->name('staff.messages.compose');

    Route::post('/messages/compose', [StaffController::class, 'chatComposeStore'])
        ->name('staff.messages.compose.store');

    Route::get('/messages/{id}', [StaffController::class, 'chatShow'])
        ->name('staff.messages.show');

    Route::post('/messages/{id}/read', [StaffController::class, 'markChatMessagesRead'])
        ->name('staff.messages.read');

    Route::post('/messages/{id}/reply', [StaffController::class, 'chatReply'])
        ->name('staff.messages.reply');

    // Attendance Management
    Route::get('/attendance', [StaffController::class, 'selectEvent'])
        ->name('staff.attendance');

    Route::get('/attendance/{event}', [StaffController::class, 'markAttendance'])
        ->name('staff.attendance.mark');

    Route::get('/attendance/{event}/report', [StaffController::class, 'attendanceReport'])
        ->name('staff.attendance.report');

    // Allowance Release Management
    Route::get('/allowances', [StaffController::class, 'allowances'])
        ->name('staff.allowances');

    Route::get('/allowances/{id}/print', [StaffController::class, 'printAllowance'])
        ->name('staff.allowances.print');

    // Office Logbook
    Route::get('/logbook', [StaffController::class, 'officeLogbook'])
        ->name('staff.logbook');

    Route::post('/logbook', [StaffController::class, 'storeOfficeLogbook'])
        ->name('staff.logbook.store');

    Route::get('/reports/logbook', [StaffController::class, 'officeLogbookReport'])
        ->name('staff.logbook.report');

    // Reports
    Route::get('/reports', [StaffController::class, 'reports'])
        ->name('staff.reports');

    // View-only senior records and application monitoring
    Route::get('/seniors', [\App\Http\Controllers\StaffSeniorController::class, 'index'])
        ->name('staff.seniors');
    Route::get('/seniors/print', [\App\Http\Controllers\StaffSeniorController::class, 'print'])
        ->name('staff.seniors.print');
    Route::get('/seniors/{id}', [\App\Http\Controllers\StaffSeniorController::class, 'show'])
        ->whereNumber('id')
        ->name('staff.seniors.show');
    Route::get('/applications', [\App\Http\Controllers\StaffSeniorController::class, 'applications'])
        ->name('staff.applications');

    Route::get('/reports/seniors', [StaffController::class, 'seniorReport'])
        ->name('staff.reports.seniors');

    Route::get('/reports/allowance', [StaffController::class, 'allowanceReport'])
        ->name('staff.reports.allowance');

    Route::get('/reports/pension-no-shows', [StaffController::class, 'pensionNoShowReport'])
        ->name('staff.reports.pension-no-shows');

});


/*
|--------------------------------------------------------------------------
| BARANGAY ADMIN (session role: barangay_admin)
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:barangay_admin')
    ->prefix('barangay')
    ->name('barangay.')
    ->group(function () {

    Route::get('/dashboard', [BarangayController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/seniors', [BarangayController::class, 'seniors'])
        ->name('seniors');

    Route::get('/health-referrals', [\App\Http\Controllers\HealthReferralController::class, 'barangayIndex'])
        ->name('health_referrals.index');
    Route::get('/health-referrals/{id}', [\App\Http\Controllers\HealthReferralController::class, 'barangayShow'])
        ->whereNumber('id')
        ->name('health_referrals.show');
    Route::post('/health-referrals/{id}/updates', [\App\Http\Controllers\HealthReferralController::class, 'barangayUpdate'])
        ->whereNumber('id')
        ->name('health_referrals.update');

    Route::get('/members', [BarangayController::class, 'members'])
        ->name('members');

    Route::get('/allowances', [BarangayController::class, 'allowances'])
        ->name('allowances');
    Route::post('/allowances/bulk-claim', [BarangayController::class, 'bulkClaimAllowances'])
        ->name('allowances.bulk_claim');
    Route::post('/allowances/{id}/claim-status', [BarangayController::class, 'updateAllowanceClaim'])
        ->whereNumber('id')
        ->name('allowances.claim_status');

    Route::get('/applications', [BarangayController::class, 'applications'])
        ->name('applications');
    Route::get('/account-verifications', [SeniorAccountClaimController::class, 'barangayIndex'])
        ->name('account_verifications');
    Route::post('/account-verifications/{claimId}', [SeniorAccountClaimController::class, 'barangayReview'])
        ->whereNumber('claimId')
        ->name('account_verifications.review');
    Route::post('/applications/{id}/incentive-claimed', [BarangayController::class, 'confirmIncentiveClaim'])
        ->whereNumber('id')
        ->name('applications.incentive_claimed');
    Route::get('/pension-no-show-schedules', [PensionNoShowScheduleController::class, 'barangayIndex'])
        ->name('pension_no_show_schedules');
    Route::post('/pension-no-show-schedules/{scheduleId}/claims/{allowanceId}', [PensionNoShowScheduleController::class, 'recordFollowUpClaim'])
        ->whereNumber(['scheduleId', 'allowanceId'])
        ->name('pension_no_show_schedules.claim');
    Route::post('/pension-no-show-schedules/{scheduleId}/report', [PensionNoShowScheduleController::class, 'submitBarangayReport'])
        ->whereNumber('scheduleId')
        ->name('pension_no_show_schedules.report');

    Route::get('/events', [BarangayController::class, 'events'])
        ->name('events');

    Route::get('/announcements', [BarangayController::class, 'announcements'])
        ->name('announcements');

    Route::get('/broadcasts', [BarangayController::class, 'broadcasts'])
        ->name('broadcasts');
    Route::post('/broadcasts/notifications/{notificationId}/read', [BarangayController::class, 'markBroadcastRead'])
        ->whereNumber('notificationId')
        ->name('broadcasts.read');
    Route::post('/broadcasts/{broadcastId}/acknowledge', [BarangayController::class, 'acknowledgeBroadcast'])
        ->whereNumber('broadcastId')
        ->name('broadcasts.acknowledge');

    Route::get('/events/{id}/attendance', [BarangayController::class, 'eventAttendance'])
        ->name('events.attendance');
    Route::post('/events/{id}/attendance/sync', [BarangayController::class, 'synchronizeEventAttendanceRoster'])
        ->whereNumber('id')
        ->name('events.attendance.sync');
    Route::post('/events/{id}/attendance/{participant}/present', [BarangayController::class, 'markEventAttendancePresent'])
        ->whereNumber(['id', 'participant'])
        ->name('events.attendance.present');
    Route::post('/events/{id}/attendance/{participant}/absent', [BarangayController::class, 'markEventAttendanceAbsent'])
        ->whereNumber(['id', 'participant'])
        ->name('events.attendance.absent');

    Route::get('/reports', [BarangayController::class, 'reports'])
        ->name('reports');

    Route::get('/seniors/archive-requests', [BarangayController::class, 'archiveRequests'])
        ->name('seniors.archive_requests');

    Route::get('/seniors/register', [BarangayController::class, 'registerSenior'])
        ->name('seniors.register');

    Route::post('/seniors/register', [BarangayController::class, 'storeSenior'])
        ->name('seniors.register.submit');

    Route::get('/seniors/{id}', [BarangayController::class, 'showSenior'])
        ->whereNumber('id')
        ->name('seniors.show');

    Route::post('/seniors/{id}/allow-resubmission', [BarangayController::class, 'allowResubmission'])
        ->whereNumber('id')
        ->name('seniors.allow_resubmission');
    Route::post('/seniors/{id}/status', [BarangayController::class, 'updateRegistrationStatus'])
        ->whereNumber('id')
        ->name('seniors.status');
    Route::get('/id-notifications', [SeniorIdHandoffController::class, 'barangayNotifications'])
        ->name('id_notifications');
    Route::post('/seniors/{seniorId}/mark-id-collected', [SeniorIdHandoffController::class, 'markCollected'])
        ->whereNumber('seniorId')
        ->name('seniors.id_collected');

    // Archiving — deceased / transferred
    Route::post('/seniors/bulk-interview', [BarangayController::class, 'bulkSetInterview'])
        ->name('seniors.bulk_interview');
    Route::post('/seniors/archive-requests', [BarangayController::class, 'submitArchiveRequests'])
        ->name('seniors.archive.requests');

    Route::post('/seniors/{id}/archive', [BarangayController::class, 'archiveSenior'])
        ->name('seniors.archive');

    Route::post('/seniors/{id}/restore', [BarangayController::class, 'restoreSenior'])
        ->name('seniors.restore');
});


