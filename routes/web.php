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
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\SystemAdminController;
use App\Http\Controllers\FederationPresidentController;
use App\Http\Controllers\SeniorIdHandoffController;
use App\Http\Controllers\HeadArchiveRequestController;
use App\Http\Controllers\PensionNoShowScheduleController;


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

// Status of an application without logging in (tracking number on the slip + the senior's birthdate).
Route::get('/track', [\App\Http\Controllers\PublicTrackingController::class, 'form'])
    ->middleware('throttle:30,1')
    ->name('public.track');
Route::post('/track', [\App\Http\Controllers\PublicTrackingController::class, 'check'])
    ->middleware('throttle:10,1')
    ->name('public.track.check');

// Scanned QR code on a senior's digital OSCA ID: is the ID valid? (more details for signed-in OSCA staff)
Route::get('/id/{senior}/{sig}', [\App\Http\Controllers\IdVerifyController::class, 'show'])
    ->whereNumber('senior')
    ->where('sig', '[a-f0-9]{20}')
    ->middleware('throttle:30,1')
    ->name('id.verify');

// Public chatbot answers and service details, plus own requests for a signed-in senior.
Route::middleware('throttle:60,1')->prefix('assistant')->group(function () {
    Route::post('/ask', [\App\Http\Controllers\AssistantGuideController::class, 'ask'])->name('assistant.ask');
    Route::get('/services', [\App\Http\Controllers\AssistantGuideController::class, 'services'])->name('assistant.services');
    Route::get('/services/{slug}', [\App\Http\Controllers\AssistantGuideController::class, 'service'])->name('assistant.service');
    Route::get('/my-requests', [\App\Http\Controllers\AssistantGuideController::class, 'requests'])->name('assistant.requests');
    Route::get('/my-requests/{id}', [\App\Http\Controllers\AssistantGuideController::class, 'request'])->whereNumber('id')->name('assistant.request');
});

Route::get('/about', function () {
    return view('about');
})->middleware('portal.guest')->name('about');

Route::view('/privacy', 'privacy')->middleware('portal.guest')->name('privacy.notice');

Route::get('/osca', function () {
    $officeMembers = \App\Services\OscaDirectory::officeMembers();
    $barangayPresidents = \App\Services\OscaDirectory::barangayPresidents();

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
Route::middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')->group(function () {
    Route::get('/admin/messages', [AdminPortalController::class, 'chatInbox'])
        ->name('admin.chat.inbox');

    // Legacy senior-chat API remains limited to its supported admin roles.
    Route::middleware('admin.role:head_admin,encoder,barangay_admin')->group(function () {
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
Route::middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')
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
Route::middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')->group(function () {
    Route::post('/admin/profile/photo', [\App\Http\Controllers\AdminProfilePhotoController::class, 'store'])->name('admin.profile.photo.store');
    Route::post('/admin/profile/photo/remove', [\App\Http\Controllers\AdminProfilePhotoController::class, 'destroy'])->name('admin.profile.photo.destroy');
    Route::post('/admin/profile/birthdate', [\App\Http\Controllers\AdminProfilePhotoController::class, 'birthdate'])->middleware('throttle:20,1')->name('admin.profile.birthdate');
    Route::get('/admin/profile/photo/{source}/{id}', [\App\Http\Controllers\AdminProfilePhotoController::class, 'show'])
        ->whereIn('source', ['admin', 'barangay'])->whereNumber('id')->name('admin.profile.photo.show');
});

// Search suggestions while an admin types (seniors by name or OSCA ID).
Route::middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')
    ->get('/admin/search/seniors', [\App\Http\Controllers\SearchSuggestController::class, 'seniors'])
    ->name('admin.search.seniors');

// Notifications are shared by every admin role, including MSWDO and LGU.
Route::middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')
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
    // Find an application by tracking number (OSCA-2026-00123) or senior name.
    Route::get('/admin/applications/track', [\App\Http\Controllers\ApplicationTrackingController::class, 'index'])
        ->name('admin.applications.track');
    Route::get('/admin/applications/{id}/track', [\App\Http\Controllers\ApplicationTrackingController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.applications.track.show');
    // Printed slip for the senior (tracking number, office, originals to bring).
    Route::get('/admin/applications/{id}/slip', [\App\Http\Controllers\ApplicationTrackingController::class, 'slip'])
        ->whereNumber('id')
        ->name('admin.applications.slip');
    Route::get('/admin/applications/{id}/documents', [\App\Http\Controllers\ApplicationDocumentController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.applications.documents');
    Route::post('/admin/applications/{id}/originals', [\App\Http\Controllers\ApplicationDocumentController::class, 'receiveOriginals'])
        ->whereNumber('id')
        ->name('admin.applications.originals');
    Route::post('/admin/applications/{id}/documents/{index}/flag', [\App\Http\Controllers\ApplicationDocumentController::class, 'flag'])
        ->whereNumber(['id', 'index'])
        ->name('admin.applications.documents.flag');
    Route::post('/admin/applications/{id}/documents/layout', [\App\Http\Controllers\ApplicationDocumentController::class, 'saveLayout'])
        ->whereNumber('id')
        ->middleware('throttle:30,1')
        ->name('admin.applications.documents.layout');
    Route::get('/admin/applications/{id}/documents/{index}', [\App\Http\Controllers\ApplicationDocumentController::class, 'file'])
        ->whereNumber(['id', 'index'])
        ->name('admin.applications.documents.file');
});

// Cover page description of a printed report, saved per report page.
Route::post('/admin/reports/cover', [\App\Http\Controllers\ReportCoverController::class, 'save'])
    ->middleware('admin.role:head_admin,encoder,barangay_admin,system_admin,federation_president')
    ->name('admin.reports.cover');

// Downloadable form of a service (signed-in seniors and admins; the controller checks).
Route::get('/services/{id}/form', [\App\Http\Controllers\ServiceFormController::class, 'download'])
    ->whereNumber('id')
    ->name('services.form');

// The senior profile in the centered pop-up, the same for every admin who views seniors.
Route::get('/admin/seniors/{id}/profile', [\App\Http\Controllers\SeniorProfileController::class, 'frame'])
    ->middleware('admin.role:head_admin,encoder,barangay_admin')
    ->whereNumber('id')
    ->name('admin.seniors.profile');

// Saved representatives of a senior, kept by the Encoder or the senior's Barangay.
Route::post('/admin/seniors/{seniorId}/representatives', [\App\Http\Controllers\SeniorRepresentativeController::class, 'store'])
    ->middleware('admin.role:encoder,barangay_admin')
    ->whereNumber('seniorId')
    ->name('admin.seniors.representatives.store');
Route::post('/admin/seniors/{seniorId}/representatives/{id}/remove', [\App\Http\Controllers\SeniorRepresentativeController::class, 'remove'])
    ->middleware('admin.role:encoder,barangay_admin')
    ->whereNumber(['seniorId', 'id'])
    ->name('admin.seniors.representatives.remove');

// The Date Issued on the senior's physical OSCA ID (shown on the digital ID).
Route::post('/admin/seniors/{id}/osca-id-issued', [\App\Http\Controllers\SeniorOscaIdDateController::class, 'update'])
    ->middleware('admin.role:encoder,barangay_admin')
    ->whereNumber('id')
    ->name('admin.seniors.osca_id_issued');

// Every document in a senior's record (registration IDs too), on printable A4 pages.
Route::middleware('admin.role:head_admin,encoder,federation_president,barangay_admin')->group(function () {
    Route::get('/admin/seniors/{id}/documents', [\App\Http\Controllers\SeniorDocumentController::class, 'show'])
        ->whereNumber('id')
        ->name('admin.seniors.documents');
    Route::post('/admin/seniors/{id}/documents/layout', [\App\Http\Controllers\SeniorDocumentController::class, 'saveLayout'])
        ->whereNumber('id')
        ->middleware('throttle:30,1')
        ->name('admin.seniors.documents.layout');
    Route::get('/admin/seniors/{id}/documents/{document}/view', [\App\Http\Controllers\SeniorDocumentController::class, 'pair'])
        ->whereNumber(['id', 'document'])
        ->name('admin.seniors.documents.view');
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
    // The signed form lets a representative claim; downloading it never marks the release as claimed.
    Route::get('/senior/allowances/{allowanceId}/authorization-form', [\App\Http\Controllers\PensionClaimingController::class, 'seniorForm'])
        ->whereNumber('allowanceId')
        ->name('senior.allowances.authorization_form');
    Route::post('/senior/health-referrals/{id}/updates', [\App\Http\Controllers\HealthReferralController::class, 'seniorUpdate'])
        ->whereNumber('id')
        ->name('senior.health_referrals.update');
    Route::get('/senior/health-referrals/{id}/letter', [\App\Http\Controllers\HealthReferralController::class, 'seniorLetter'])
        ->whereNumber('id')
        ->name('senior.health_referrals.letter');
    Route::post('/senior/health-referrals/{id}/printed', [\App\Http\Controllers\HealthReferralController::class, 'seniorPrinted'])
        ->whereNumber('id')
        ->name('senior.health_referrals.printed');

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

Route::post('/senior/register/contact-code', [\App\Http\Controllers\RegistrationContactController::class, 'send'])
    ->middleware('throttle:10,1')
    ->name('senior.register.contact_code');

Route::post('/senior/register', [SeniorAccountClaimController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('senior.register.submit');

Route::post('/senior/register/check-osca-id', [SeniorAccountClaimController::class, 'checkOscaId'])
    ->middleware('throttle:30,1')
    ->name('senior.register.check-osca-id');

Route::post('/senior/register/check-identity', [SeniorAccountClaimController::class, 'checkIdentity'])
    ->middleware('throttle:30,1')
    ->name('senior.register.check-identity');

Route::post('/senior/register/verify-reference', [SeniorAccountClaimController::class, 'verifyReference'])
    ->middleware('throttle:5,1')
    ->name('senior.register.verify-reference');

Route::get('/get-sitios/{barangay_id}', [SeniorRegisterController::class, 'getSitios'])
    ->name('get.sitios');

Route::get('/senior/login', [SeniorLoginController::class, 'showLoginForm'])
    ->middleware('portal.guest')
    ->name('senior.login.form');

Route::post('/senior/login', [SeniorLoginController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('senior.login');

// Family access: one family member per senior, approved by the senior's Barangay.
Route::get('/family/register', [\App\Http\Controllers\FamilyAccessController::class, 'create'])
    ->middleware('portal.guest')
    ->name('family.register');
Route::post('/family/register', [\App\Http\Controllers\FamilyAccessController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('family.register.store');
Route::get('/family/login', [\App\Http\Controllers\FamilyAccessController::class, 'showLogin'])
    ->middleware('portal.guest')
    ->name('family.login.form');
Route::post('/family/login', [\App\Http\Controllers\FamilyAccessController::class, 'login'])
    ->middleware('throttle:20,1')
    ->name('family.login');

Route::post('/senior/unlock-request', [SeniorLoginController::class, 'requestUnlock'])
    ->middleware('throttle:5,10')
    ->name('senior.unlock.request');

Route::get('/senior/forgot-password', [SeniorLoginController::class, 'showForgotPasswordForm'])
    ->middleware('portal.guest')
    ->name('senior.password.request');

Route::post('/senior/forgot-password', [SeniorLoginController::class, 'sendForgotPassword'])
    ->middleware('throttle:10,1')
    ->name('senior.password.email');
// The code sent by email or SMS, and the new password.
Route::get('/senior/forgot-password/code', [SeniorLoginController::class, 'showResetWithCode'])
    ->middleware('portal.guest')
    ->name('senior.password.verify');
Route::post('/senior/forgot-password/code', [SeniorLoginController::class, 'resetWithCode'])
    ->middleware('throttle:20,1')
    ->name('senior.password.reset');
Route::post('/senior/forgot-password/resend', [SeniorLoginController::class, 'resendResetCode'])
    ->middleware('throttle:6,1')
    ->name('senior.password.resend');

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

    // Age incentives and the Social Pension, on one page.
    Route::match(['get', 'post'], '/financial-incentives', [SeniorPortalController::class, 'services'])
        ->name('incentives');
    Route::get('/my-pension', [SeniorPortalController::class, 'myPension'])
        ->name('my_pension');

    Route::get('/profile', [SeniorPortalController::class, 'profile'])
        ->name('profile');

    Route::get('/profile/edit', [SeniorPortalController::class, 'editProfileForm'])
        ->name('profile.edit');

    Route::post('/profile/documents', [SeniorPortalController::class, 'uploadDocument'])
        ->name('documents.upload');
    Route::post('/profile/osca-id-date', [SeniorPortalController::class, 'saveOscaIdDate'])
        ->name('osca_id_date');
    // Saved representatives (kinatawan) and the list of what the senior has received.
    Route::post('/profile/representatives', [\App\Http\Controllers\SeniorRepresentativeController::class, 'storeOwn'])
        ->middleware('throttle:20,1')
        ->name('representatives.store');
    Route::post('/profile/representatives/{id}/remove', [\App\Http\Controllers\SeniorRepresentativeController::class, 'removeOwn'])
        ->whereNumber('id')
        ->name('representatives.remove');
    Route::get('/my-benefits', [\App\Http\Controllers\SeniorBenefitsController::class, 'index'])
        ->name('benefits');
    // Aking Kalendaryo, emergency card, and reports of businesses that refused the senior discount.
    Route::get('/calendar', [\App\Http\Controllers\SeniorCalendarController::class, 'index'])
        ->name('calendar');
    Route::get('/calendar.ics', [\App\Http\Controllers\SeniorCalendarController::class, 'ics'])
        ->middleware('throttle:20,1')
        ->name('calendar.ics');
    Route::get('/emergency-card', [\App\Http\Controllers\SeniorCalendarController::class, 'emergencyCard'])
        ->name('emergency_card');
    Route::get('/discount-reports', [\App\Http\Controllers\DiscountReportController::class, 'mine'])
        ->name('discount_reports.index');
    Route::post('/discount-reports', [\App\Http\Controllers\DiscountReportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('discount_reports.store');
    Route::post('/rsvp', [\App\Http\Controllers\SeniorRsvpController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('rsvp');
    Route::post('/profile/edit', [SeniorPortalController::class, 'updateProfile'])
        ->name('profile.update');
    // A new email or mobile number is confirmed with a code first.
    Route::get('/profile/verify-contact', [SeniorPortalController::class, 'showContactCode'])
        ->name('profile.verify_contact');
    Route::post('/profile/verify-contact', [SeniorPortalController::class, 'verifyContactCode'])
        ->middleware('throttle:20,1')
        ->name('profile.verify_contact.submit');
    Route::post('/profile/verify-contact/resend', [SeniorPortalController::class, 'resendContactCode'])
        ->middleware('throttle:6,1')
        ->name('profile.verify_contact.resend');

    Route::get('/account-settings', [SeniorPortalController::class, 'accountSettings'])
        ->name('account.settings');

    Route::post('/account-settings/password', [SeniorPortalController::class, 'updateAccountPassword'])
        ->name('account.settings.password');
    Route::post('/account-settings/devices/{deviceId}/sign-out', [SeniorPortalController::class, 'signOutDevice'])
        ->whereNumber('deviceId')
        ->name('account.devices.sign_out');
    Route::post('/account-settings/devices/sign-out-others', [SeniorPortalController::class, 'signOutOtherDevices'])
        ->name('account.devices.sign_out_others');
    Route::post('/account-settings/notifications', [SeniorPortalController::class, 'updateNoticeSettings'])
        ->name('account.notifications');
    Route::post('/account-settings/family/remove', [\App\Http\Controllers\FamilyAccessController::class, 'revokeOwn'])
        ->name('account.family.revoke');
    Route::get('/account-settings/my-data', [SeniorPortalController::class, 'downloadMyData'])
        ->middleware('throttle:6,1')
        ->name('account.my_data');

    Route::get('/announcements', [SeniorPortalController::class, 'announcements'])
        ->name('announcements');

    Route::match(['get', 'post'], '/services', [SeniorPortalController::class, 'services'])
        ->name('services');

    Route::post('/my-applications/{id}/requested-document', [\App\Http\Controllers\SeniorSelfServiceController::class, 'uploadRequestedDocument'])
        ->whereNumber('id')
        ->name('applications.upload_document');
    Route::post('/my-applications/{id}/feedback', [\App\Http\Controllers\SeniorSelfServiceController::class, 'sendFeedback'])
        ->whereNumber('id')
        ->middleware('throttle:10,1')
        ->name('applications.feedback');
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
    Route::post('/health-update/illnesses', [SeniorPortalController::class, 'updateIllnessTreatment'])
        ->name('health_update.illnesses');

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
    ->middleware('throttle:20,1')
    ->name('admin.login.submit');

// The PIN every admin types after the password (set on the first sign-in).
Route::get('/admin/login/pin', [AdminAuthController::class, 'showPin'])
    ->middleware('portal.guest')
    ->name('admin.login.pin');
Route::post('/admin/login/pin', [AdminAuthController::class, 'submitPin'])
    ->middleware('throttle:20,1')
    ->name('admin.login.pin.submit');
// Changing the PIN while signed in, and the lock screen after the admin was idle.
Route::get('/admin/pin', [AdminAuthController::class, 'showChangePin'])->name('admin.pin');
Route::post('/admin/pin', [AdminAuthController::class, 'changePin'])->middleware('throttle:10,1')->name('admin.pin.update');
Route::get('/admin/locked', [AdminAuthController::class, 'showLocked'])->name('admin.locked');
// An Encoder who is also the System Admin switches between the two with the account password.
Route::middleware('admin.role:encoder,system_admin')->group(function () {
    Route::get('/admin/switch-role', [AdminAuthController::class, 'showSwitchRole'])->name('admin.switch_role');
    Route::post('/admin/switch-role', [AdminAuthController::class, 'switchRole'])->middleware('throttle:10,1')->name('admin.switch_role.submit');
});
Route::post('/admin/unlock', [AdminAuthController::class, 'unlock'])->middleware('throttle:20,1')->name('admin.unlock');
Route::post('/admin/activity', [AdminAuthController::class, 'activity'])->middleware('throttle:30,1')->name('admin.activity');

// Push notifications on phones and computers (senior and admin accounts).
Route::post('/push/subscribe', [\App\Http\Controllers\PushController::class, 'subscribe'])->middleware('throttle:20,1')->name('push.subscribe');
Route::post('/push/unsubscribe', [\App\Http\Controllers\PushController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('push.unsubscribe');
Route::get('/push/latest', [\App\Http\Controllers\PushController::class, 'latest'])->middleware('throttle:60,1')->name('push.latest');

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
    // Data Privacy Act: who opened which senior's documents.
    Route::get('/document-access', [SystemAdminController::class, 'documentAccess'])
        ->name('document_access');

    Route::get('/errors', [SystemAdminController::class, 'errorLog'])
        ->name('errors');
    Route::post('/errors/clear', [SystemAdminController::class, 'clearErrorLog'])
        ->name('errors.clear');
    Route::get('/health', [SystemAdminController::class, 'health'])
        ->name('health');
    Route::get('/devices', [\App\Http\Controllers\SystemAdminDeviceSessionController::class, 'index'])
        ->name('devices');
    Route::post('/devices/sign-out-others', [\App\Http\Controllers\SystemAdminDeviceSessionController::class, 'signOutOthers'])
        ->name('devices.sign_out_others');
    Route::post('/devices/{deviceId}/sign-out', [\App\Http\Controllers\SystemAdminDeviceSessionController::class, 'revoke'])
        ->whereNumber('deviceId')
        ->name('devices.revoke');

    // Settings & Maintenance
    // Data Privacy (RA 10173 removal upon request) and Permissions (role toggles), in the Settings hub.
    Route::get('/settings/data-privacy', [\App\Http\Controllers\SystemPrivacyController::class, 'privacy'])
        ->name('privacy');
    Route::post('/settings/data-privacy/{seniorId}/remove', [\App\Http\Controllers\SystemPrivacyController::class, 'removePersonalData'])
        ->whereNumber('seniorId')
        ->name('privacy.remove');
    Route::get('/settings/permissions', [\App\Http\Controllers\SystemPrivacyController::class, 'permissions'])
        ->name('permissions');
    Route::post('/settings/permissions', [\App\Http\Controllers\SystemPrivacyController::class, 'updatePermissions'])
        ->name('permissions.update');

    Route::get('/settings', [SystemAdminController::class, 'settingsIndex'])
        ->name('settings');
    Route::post('/settings', [SystemAdminController::class, 'updateSettings'])
        ->name('settings.update');
    Route::post('/settings/smtp', [SystemAdminController::class, 'updateMailSettings'])
        ->name('settings.smtp.update');
    Route::post('/settings/smtp/test', [SystemAdminController::class, 'testMailSettings'])
        ->name('settings.smtp.test');
    Route::post('/settings/sms', [SystemAdminController::class, 'updateSmsSettings'])
        ->name('settings.sms.update');
    Route::post('/settings/sms/test', [SystemAdminController::class, 'testSmsSettings'])
        ->name('settings.sms.test');
    Route::post('/settings/sms/messages', [SystemAdminController::class, 'updateSmsTemplates'])
        ->name('settings.sms.templates');
    Route::post('/settings/links', [SystemAdminController::class, 'updatePublicLinks'])
        ->name('settings.links.update');
    Route::post('/settings/site-link', [SystemAdminController::class, 'updateSiteLink'])
        ->name('settings.site_link.update');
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
    Route::post('/settings/unused-uploads/delete', [SystemAdminController::class, 'deleteUnusedUploads'])
        ->middleware('throttle:5,1')
        ->name('settings.unused_uploads.delete');
    Route::post('/settings/backup', [SystemAdminController::class, 'createDatabaseBackup'])
        ->name('settings.backup.create');
    Route::post('/settings/backup/files', [SystemAdminController::class, 'createFilesBackup'])
        ->middleware('throttle:5,1')
        ->name('settings.backup.files');
    Route::get('/settings/backup/{filename}', [SystemAdminController::class, 'downloadDatabaseBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('settings.backup.download');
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
        Route::get('/incentives', [\App\Http\Controllers\IncentiveProgressController::class, 'federation'])
            ->name('incentives');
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
        Route::get('/service-applications/service/{service}', [FederationPresidentController::class, 'serviceApplicationsFor'])
            ->where('service', '[A-Za-z0-9_\-]+')
            ->name('service_applications.service');
        Route::get('/service-applications/{id}', [FederationPresidentController::class, 'serviceApplicationShow'])
            ->whereNumber('id')
            ->name('service_applications.show');
        Route::get('/service-applications/{id}/requirement-file', [FederationPresidentController::class, 'downloadServiceApplicationDocument'])
            ->whereNumber('id')
            ->name('service_applications.requirement_file');
        Route::post('/service-applications/{id}/request-document', [\App\Http\Controllers\SeniorSelfServiceController::class, 'requestDocument'])
            ->whereNumber('id')
            ->name('service_applications.request_document');
        Route::post('/service-applications/{id}/documents-received', [\App\Http\Controllers\SeniorSelfServiceController::class, 'saveChecklist'])
            ->whereNumber('id')
            ->name('service_applications.documents_received');
        Route::post('/service-applications/{id}/documents-reminder', [\App\Http\Controllers\SeniorSelfServiceController::class, 'remindDocuments'])
            ->middleware('throttle:10,1')
            ->whereNumber('id')
            ->name('service_applications.documents_reminder');
        Route::post('/service-applications/bulk-advance', [FederationPresidentController::class, 'bulkAdvanceApplications'])
            ->name('service_applications.bulk_advance');
        Route::get('/service-applications/pickup-schedule', [FederationPresidentController::class, 'pickupSchedule'])
            ->name('service_applications.pickups');
        Route::post('/service-applications/pickup-schedule/capacity', [FederationPresidentController::class, 'savePickupCapacity'])
            ->name('service_applications.pickups.capacity');
        Route::post('/service-applications/{id}/pickup', [FederationPresidentController::class, 'movePickup'])
            ->whereNumber('id')
            ->name('service_applications.pickup');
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

    // Senior Citizen Management
    Route::get('/head_admin/seniors', [AdminPortalController::class, 'headSeniors'])
        ->name('admin.head.seniors');
    Route::get('/head_admin/senior-id-issuance', [SeniorIdHandoffController::class, 'pendingIssuance'])
        ->name('admin.head.senior_id_issuance');
    Route::post('/head_admin/senior-id-issuance/issue', [SeniorIdHandoffController::class, 'issueIds'])
        ->name('admin.head.seniors.issue_ids');
    Route::post('/head_admin/senior-id-issuance/ready', [SeniorIdHandoffController::class, 'markManyReadyForPickup'])
        ->name('admin.head.seniors.ids_ready');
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
    Route::get('/head_admin/validation', [\App\Http\Controllers\SeniorValidationController::class, 'headIndex'])
        ->name('admin.head.validation');
    Route::post('/head_admin/validation/start', [\App\Http\Controllers\SeniorValidationController::class, 'start'])
        ->name('admin.head.validation.start');
    Route::post('/head_admin/validation/{roundId}/close', [\App\Http\Controllers\SeniorValidationController::class, 'close'])
        ->whereNumber('roundId')
        ->name('admin.head.validation.close');
    Route::get('/head_admin/pension-no-show-schedules', [PensionNoShowScheduleController::class, 'headIndex'])
        ->name('admin.head.pension_no_show_schedules');
    Route::post('/head_admin/pension-releases/{releaseId}/review', [PensionNoShowScheduleController::class, 'reviewReleaseReport'])
        ->whereNumber('releaseId')
        ->name('admin.head.pension_releases.review');
    Route::post('/head_admin/allowances/{id}/end', [AdminPortalController::class, 'endAllowanceRelease'])
        ->whereNumber('id')
        ->name('admin.head.allowances.end');
    Route::post('/head_admin/pension-roster-imports/{id}/return', [AdminPortalController::class, 'returnSocialPensionRoster'])
        ->whereNumber('id')
        ->name('admin.head.allowances.pension_roster.return');
    // Social pension roster: uploaded by the OSCA Head, counted and matched right away, then scheduled.
    Route::get('/head_admin/pension-roster', [\App\Http\Controllers\PensionRosterController::class, 'index'])
        ->name('admin.head.pension_roster');
    Route::get('/head_admin/pension-roster/template', [\App\Http\Controllers\PensionRosterController::class, 'downloadTemplate'])
        ->name('admin.head.pension_roster.template');
    Route::post('/head_admin/pension-roster', [\App\Http\Controllers\PensionRosterController::class, 'upload'])
        ->name('admin.head.pension_roster.upload');
    // Or tick the seniors in the system: same columns and checks as a file.
    Route::get('/head_admin/pension-roster/pick-list', [\App\Http\Controllers\PensionRosterController::class, 'pickList'])
        ->name('admin.head.pension_roster.pick_list');
    Route::post('/head_admin/pension-roster/pick', [\App\Http\Controllers\PensionRosterController::class, 'pick'])
        ->middleware('throttle:20,1')
        ->name('admin.head.pension_roster.pick');
    Route::post('/head_admin/pension-roster/{batchId}/entries/{entryId}', [\App\Http\Controllers\PensionRosterController::class, 'updateEntry'])
        ->whereNumber(['batchId', 'entryId'])
        ->name('admin.head.pension_roster.entries.update');
    // Seniors on the masterlist who are deceased or archived in OSCA: printable / CSV to send to the LGU.
    Route::get('/head_admin/pension-roster/{batchId}/report-to-lgu', [\App\Http\Controllers\PensionRosterController::class, 'reportToLgu'])
        ->whereNumber('batchId')
        ->name('admin.head.pension_roster.report_to_lgu');
    // The official masterlist exactly as imported, for the record.
    Route::get('/head_admin/pension-roster/{batchId}/download', [\App\Http\Controllers\PensionRosterController::class, 'downloadImported'])
        ->whereNumber('batchId')
        ->name('admin.head.pension_roster.download');
    Route::post('/head_admin/pension-roster/{batchId}/release', [\App\Http\Controllers\PensionRosterController::class, 'release'])
        ->whereNumber('batchId')
        ->name('admin.head.pension_roster.release');
    Route::post('/head_admin/pension-no-show-schedules', [PensionNoShowScheduleController::class, 'create'])
        ->name('admin.head.pension_no_show_schedules.create');
    Route::post('/head_admin/pension-no-show-schedules/{scheduleId}/review', [PensionNoShowScheduleController::class, 'reviewConsolidation'])
        ->whereNumber('scheduleId')
        ->name('admin.head.pension_no_show_schedules.review');
    Route::get('/head_admin/pension-no-show-schedules/{scheduleId}/print-report', [PensionNoShowScheduleController::class, 'printConsolidatedReport'])
        ->whereNumber('scheduleId')
        ->name('admin.head.pension_no_show_schedules.print_report');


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
    Route::get('/head_admin/services', [\App\Http\Controllers\HeadServiceApplicationsController::class, 'index'])
        ->name('admin.head.services');
    Route::get('/head_admin/services/applications/{service}', [\App\Http\Controllers\HeadServiceApplicationsController::class, 'applicants'])
        ->where('service', '[A-Za-z0-9_\-]+')
        ->name('admin.head.services.applicants');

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
    Route::get('/head_admin/events/create', [AdminPortalController::class, 'createEvent'])
        ->name('admin.head.events.create');
    Route::post('/head_admin/events/store', [AdminPortalController::class, 'storeEvent'])
        ->name('admin.head.events.store');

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

    Route::post('/admin/allowances/release/{id}/payout-date', [AdminPortalController::class, 'changePayoutDate'])
        ->whereNumber('id')
        ->middleware('throttle:10,1')
        ->name('admin.head.allowances.payout_date');

    Route::get('/admin/allowances/release/{id}/print', [AdminPortalController::class, 'printAllowanceRelease'])
        ->name('admin.head.allowances.print_release');

    // Municipal no-show report (by barangay) and the representative authorization form; neither changes a claim.
    Route::get('/admin/allowances/release/{releaseId}/no-show-report', [\App\Http\Controllers\PensionClaimingController::class, 'headNoShowReport'])
        ->whereNumber('releaseId')
        ->name('admin.head.allowances.no_show_report');
    Route::get('/admin/allowances/release/{releaseId}/payout-list', [\App\Http\Controllers\PensionClaimingController::class, 'headPayoutList'])
        ->whereNumber('releaseId')
        ->name('admin.head.allowances.payout_list');
    Route::get('/admin/allowances/{allowanceId}/authorization-form', [\App\Http\Controllers\PensionClaimingController::class, 'headForm'])
        ->whereNumber('allowanceId')
        ->name('admin.head.allowances.authorization_form');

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
    Route::get('/head_admin/budget-projection', [\App\Http\Controllers\BudgetProjectionController::class, 'index'])
        ->name('admin.head.budget_projection');
    Route::get('/head_admin/data-completeness', [\App\Http\Controllers\DssRecordsController::class, 'completeness'])
        ->name('admin.head.data_completeness');
    Route::get('/head_admin/home-visits', [\App\Http\Controllers\DssRecordsController::class, 'homeVisits'])
        ->name('admin.head.home_visits');
    Route::get('/head_admin/not-yet-reached', [\App\Http\Controllers\DssRecordsController::class, 'notReached'])
        ->name('admin.head.not_reached');
    Route::get('/head_admin/bottlenecks', [\App\Http\Controllers\DssRecordsController::class, 'bottlenecks'])
        ->name('admin.head.bottlenecks');
    Route::get('/head_admin/barangay-scorecard', [\App\Http\Controllers\DssRecordsController::class, 'scorecard'])
        ->name('admin.head.scorecard');
    Route::post('/head_admin/home-visits/{id}', [\App\Http\Controllers\DssRecordsController::class, 'markHomeVisit'])
        ->whereNumber('id')
        ->name('admin.head.home_visits.mark');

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
    Route::post('/admin/reports/incentives/{application}/reject', [\App\Http\Controllers\AdminIncentiveController::class, 'reject'])
        ->whereNumber('application')
        ->name('admin.reports.incentives.reject');
    Route::post('/admin/reports/incentives/senior/{senior}/already-claimed', [\App\Http\Controllers\AdminIncentiveController::class, 'recordPastClaim'])
        ->whereNumber('senior')
        ->name('admin.reports.incentives.record');
    // Financial Incentives: application batches (open until a deadline).
    Route::get('/head_admin/incentives/batches', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'index'])
        ->name('admin.head.incentive_batches');
    Route::post('/head_admin/incentives/batches', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'store'])
        ->name('admin.head.incentive_batches.store');
    Route::get('/head_admin/incentives/batches/{batch}', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'show'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.show');
    Route::get('/head_admin/incentives/batches/{batch}/applicants', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'applicants'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.applicants');
    Route::post('/head_admin/incentives/batches/{batch}/deadline', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'deadline'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.deadline');
    Route::post('/head_admin/incentives/batches/{batch}/close', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'close'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.close');
    Route::post('/head_admin/incentives/batches/{batch}/submit', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'submit'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.submit');
    Route::post('/head_admin/incentives/batches/{batch}/agency', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'agencyAnswer'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.agency');
    Route::post('/head_admin/incentives/batches/{batch}/payout', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'payout'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.payout');
    Route::post('/head_admin/incentives/batches/{batch}/approve', [\App\Http\Controllers\HeadIncentiveBatchController::class, 'approve'])
        ->whereNumber('batch')
        ->name('admin.head.incentive_batches.approve');
    // Older notifications still link here.
    Route::redirect('/admin/reports/birthdays', '/admin/reports/incentives');

    Route::get('/admin/reports/barangay', [AdminPortalController::class, 'reportBarangay'])
        ->name('admin.reports.barangay');

    Route::get('/admin/reports/performance', [\App\Http\Controllers\PerformanceReportController::class, 'show'])
        ->name('admin.reports.performance');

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

// Health profile: the Head Admin only views it; the Encoder and the Barangay (own barangay) edit it.
Route::get('/admin/seniors/{seniorId}/health-profile', [HealthProfileController::class, 'showForAdmin'])
    ->middleware('admin.role:head_admin,encoder,barangay_admin')
    ->whereNumber('seniorId')
    ->name('admin.health-profile.show');
Route::post('/admin/seniors/{seniorId}/health-profile', [HealthProfileController::class, 'updateForAdmin'])
    ->middleware('admin.role:encoder,barangay_admin')
    ->whereNumber('seniorId')
    ->name('admin.health-profile.update');

// Emergency card printed by the office for a senior (Barangay: its own seniors only).
Route::get('/admin/seniors/{seniorId}/emergency-card', [\App\Http\Controllers\SeniorCalendarController::class, 'staffEmergencyCard'])
    ->middleware('admin.role:head_admin,encoder,barangay_admin')
    ->whereNumber('seniorId')
    ->name('admin.seniors.emergency_card');

Route::middleware('admin.role:head_admin,encoder')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/discount-reports', [\App\Http\Controllers\DiscountReportController::class, 'index'])
            ->name('discount_reports.index');
        Route::post('/discount-reports/{id}', [\App\Http\Controllers\DiscountReportController::class, 'update'])
            ->whereNumber('id')
            ->name('discount_reports.update');
        Route::get('/senior-account-claims', [SeniorAccountClaimController::class, 'index'])
            ->name('senior_account_claims.index');

    });

/*
|--------------------------------------------------------------------------
| ENCODER (session role: encoder)
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:encoder')
    ->prefix('admin/encoder')
    ->group(function () {

    // Masterlist: data check and CSV download (to print or keep).
    Route::get('/masterlist-export', [\App\Http\Controllers\MasterlistExportController::class, 'index'])
        ->name('admin.encoder.masterlist_export');
    Route::get('/masterlist-export/check', [\App\Http\Controllers\MasterlistExportController::class, 'check'])
        ->name('admin.encoder.masterlist_export.check');
    Route::get('/masterlist-export/download', [\App\Http\Controllers\MasterlistExportController::class, 'download'])
        ->name('admin.encoder.masterlist_export.download');

    // Financial Incentives: the Encoder checks the requirements of each application.
    Route::get('/incentives', [\App\Http\Controllers\EncoderIncentiveController::class, 'index'])
        ->name('admin.encoder.incentives');
    Route::post('/incentives/{application}/verify', [\App\Http\Controllers\EncoderIncentiveController::class, 'verify'])
        ->whereNumber('application')
        ->name('admin.encoder.incentives.verify');
    Route::post('/incentives/{application}/return', [\App\Http\Controllers\EncoderIncentiveController::class, 'returnToSenior'])
        ->whereNumber('application')
        ->name('admin.encoder.incentives.return');
    Route::post('/incentives/{application}/reject', [\App\Http\Controllers\EncoderIncentiveController::class, 'reject'])
        ->whereNumber('application')
        ->name('admin.encoder.incentives.reject');
    Route::get('/incentives/list', [\App\Http\Controllers\AdminIncentiveController::class, 'printList'])
        ->name('admin.encoder.incentives.list');

    // Pension still unclaimed after the follow-up cycle: held at the office; the Encoder records the claim any day.
    Route::get('/pension-held', [\App\Http\Controllers\PensionHeldAtOfficeController::class, 'index'])
        ->name('admin.encoder.pension_held');
    Route::post('/pension-held/{allowanceId}/claim', [\App\Http\Controllers\PensionHeldAtOfficeController::class, 'record'])
        ->whereNumber('allowanceId')
        ->name('admin.encoder.pension_held.claim');

    // The Encoder applies for any senior (with or without an online account): any service or open incentive.
    Route::get('/seniors/{senior}/apply', [\App\Http\Controllers\StaffServiceApplicationController::class, 'choose'])
        ->whereNumber('senior')
        ->name('admin.encoder.seniors.apply');
    Route::get('/seniors/{senior}/apply/{slug}', [\App\Http\Controllers\StaffServiceApplicationController::class, 'form'])
        ->whereNumber('senior')->where('slug', '[A-Za-z0-9_\-]+')
        ->name('admin.encoder.seniors.apply.form');
    Route::post('/seniors/{senior}/apply/{slug}', [\App\Http\Controllers\StaffServiceApplicationController::class, 'store'])
        ->whereNumber('senior')->where('slug', '[A-Za-z0-9_\-]+')
        ->name('admin.encoder.seniors.apply.store');

    // Service Applications of the OSCA Office itself: the Encoder processes them (the Federation only views them).
    Route::get('/service-applications', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'serviceApplicationsIndex'])
        ->name('admin.encoder.service_applications.index');
    Route::get('/service-applications/service/{service}', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'serviceApplicationsFor'])
        ->where('service', '[A-Za-z0-9_\-]+')
        ->name('admin.encoder.service_applications.service');
    Route::get('/service-applications/{id}', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'serviceApplicationShow'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.show');
    Route::get('/service-applications/{id}/requirement-file', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'downloadServiceApplicationDocument'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.requirement_file');
    Route::post('/service-applications/{id}/request-document', [\App\Http\Controllers\SeniorSelfServiceController::class, 'requestDocument'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.request_document');
    Route::post('/service-applications/{id}/documents-received', [\App\Http\Controllers\SeniorSelfServiceController::class, 'saveChecklist'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.documents_received');
    Route::post('/service-applications/{id}/documents-reminder', [\App\Http\Controllers\SeniorSelfServiceController::class, 'remindDocuments'])
        ->middleware('throttle:10,1')
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.documents_reminder');
    Route::post('/service-applications/bulk-advance', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'bulkAdvanceApplications'])
        ->name('admin.encoder.service_applications.bulk_advance');
    Route::get('/service-applications/pickup-schedule', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'pickupSchedule'])
        ->name('admin.encoder.service_applications.pickups');
    Route::post('/service-applications/pickup-schedule/capacity', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'savePickupCapacity'])
        ->name('admin.encoder.service_applications.pickups.capacity');
    Route::post('/service-applications/{id}/pickup', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'movePickup'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.pickup');
    Route::post('/service-applications/{id}/receive', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'markApplicationReceived'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.receive');
    Route::post('/service-applications/{id}/reject', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'rejectApplication'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.reject');
    Route::post('/service-applications/{id}/ready-for-pickup', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'markApplicationReadyForPickup'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.ready_for_pickup');
    Route::post('/service-applications/{id}/claimed', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'markApplicationClaimed'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.claimed');
    Route::post('/service-applications/{id}/resend-update', [\App\Http\Controllers\EncoderServiceApplicationController::class, 'resendApplicationUpdate'])
        ->whereNumber('id')
        ->name('admin.encoder.service_applications.resend_update');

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

    Route::get('/health-flags', [BarangayController::class, 'healthFlags'])
        ->name('health_flags');
    Route::get('/health-referrals', [\App\Http\Controllers\HealthReferralController::class, 'barangayIndex'])
        ->name('health_referrals.index');
    Route::get('/health-referrals/{id}', [\App\Http\Controllers\HealthReferralController::class, 'barangayShow'])
        ->whereNumber('id')
        ->name('health_referrals.show');
    Route::post('/health-referrals/{id}/updates', [\App\Http\Controllers\HealthReferralController::class, 'barangayUpdate'])
        ->whereNumber('id')
        ->name('health_referrals.update');
    Route::get('/health-referrals/{id}/letter', [\App\Http\Controllers\HealthReferralController::class, 'barangayLetter'])
        ->whereNumber('id')
        ->name('health_referrals.letter');
    Route::post('/health-referrals/{id}/printed', [\App\Http\Controllers\HealthReferralController::class, 'barangayPrinted'])
        ->whereNumber('id')
        ->name('health_referrals.printed');

    Route::get('/members', [BarangayController::class, 'members'])
        ->name('members');

    Route::get('/allowances', [BarangayController::class, 'allowances'])
        ->name('allowances');
    Route::post('/allowances/bulk-claim', [BarangayController::class, 'bulkClaimAllowances'])
        ->name('allowances.bulk_claim');
    Route::post('/allowances/{id}/claim-status', [BarangayController::class, 'updateAllowanceClaim'])
        ->whereNumber('id')
        ->name('allowances.claim_status');
    // Payout day: record claims at the venue from a phone.
    Route::get('/allowances/release/{releaseId}/payout-day', [\App\Http\Controllers\PayoutDayController::class, 'show'])
        ->whereNumber('releaseId')
        ->name('allowances.payout_day');
    Route::post('/allowances/{id}/payout-claim', [\App\Http\Controllers\PayoutDayController::class, 'claim'])
        ->whereNumber('id')
        ->middleware('throttle:120,1')
        ->name('allowances.payout_claim');
    Route::post('/allowances/{id}/payout-undo', [\App\Http\Controllers\PayoutDayController::class, 'undo'])
        ->whereNumber('id')
        ->middleware('throttle:30,1')
        ->name('allowances.payout_undo');
    Route::get('/allowances/release/{releaseId}/no-show-report', [\App\Http\Controllers\PensionClaimingController::class, 'barangayNoShowReport'])
        ->whereNumber('releaseId')
        ->name('allowances.no_show_report');
    Route::get('/allowances/release/{releaseId}/payout-list', [\App\Http\Controllers\PensionClaimingController::class, 'barangayPayoutList'])
        ->whereNumber('releaseId')
        ->name('allowances.payout_list');
    Route::get('/allowances/{allowanceId}/authorization-form', [\App\Http\Controllers\PensionClaimingController::class, 'barangayForm'])
        ->whereNumber('allowanceId')
        ->name('allowances.authorization_form');

    // DSS: its seniors not served in the last 12 months, hardest to reach first.
    Route::get('/not-yet-reached', [\App\Http\Controllers\BarangayController::class, 'notReached'])
        ->name('not_reached');

    // The barangay applies for its senior (with or without an online account): any service or open incentive.
    Route::get('/seniors/{senior}/apply', [\App\Http\Controllers\StaffServiceApplicationController::class, 'choose'])
        ->whereNumber('senior')
        ->name('seniors.apply');
    Route::get('/seniors/{senior}/apply/{slug}', [\App\Http\Controllers\StaffServiceApplicationController::class, 'form'])
        ->whereNumber('senior')->where('slug', '[A-Za-z0-9_\-]+')
        ->name('seniors.apply.form');
    Route::post('/seniors/{senior}/apply/{slug}', [\App\Http\Controllers\StaffServiceApplicationController::class, 'store'])
        ->whereNumber('senior')->where('slug', '[A-Za-z0-9_\-]+')
        ->name('seniors.apply.store');

    // Financial Incentives: who among its seniors can apply, has applied or must correct something.
    Route::get('/incentives', [\App\Http\Controllers\IncentiveProgressController::class, 'barangay'])
        ->name('incentives');
    Route::post('/incentives/{batch}/remind', [\App\Http\Controllers\IncentiveProgressController::class, 'remind'])
        ->whereNumber('batch')
        ->name('incentives.remind');
    // The barangay applies for its senior, or sends the corrected document.
    Route::get('/incentives/apply/{senior}/{program}', [\App\Http\Controllers\IncentiveProgressController::class, 'applyForm'])
        ->whereNumber('senior')
        ->name('incentives.apply');
    Route::post('/incentives/apply/{senior}/{program}', [\App\Http\Controllers\IncentiveProgressController::class, 'apply'])
        ->whereNumber('senior')
        ->name('incentives.store');
    Route::post('/incentives/applications/{application}/upload', [\App\Http\Controllers\IncentiveProgressController::class, 'upload'])
        ->whereNumber('application')
        ->name('incentives.upload');

    Route::get('/applications', [BarangayController::class, 'applications'])
        ->name('applications');
    Route::get('/applications/service/{service}', [BarangayController::class, 'applicationsFor'])
        ->where('service', '[A-Za-z0-9_\-]+')
        ->name('applications.service');
    Route::get('/family-access', [\App\Http\Controllers\FamilyAccessController::class, 'barangayIndex'])
        ->name('family_access');
    Route::post('/family-access/{id}', [\App\Http\Controllers\FamilyAccessController::class, 'barangayReview'])
        ->whereNumber('id')
        ->name('family_access.review');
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

    Route::get('/validation', [\App\Http\Controllers\SeniorValidationController::class, 'barangayIndex'])
        ->name('validation');
    Route::post('/validation/living', [\App\Http\Controllers\SeniorValidationController::class, 'markLiving'])
        ->name('validation.living');
    Route::post('/validation/report', [\App\Http\Controllers\SeniorValidationController::class, 'report'])
        ->name('validation.report');
    Route::post('/validation/undo', [\App\Http\Controllers\SeniorValidationController::class, 'undo'])
        ->name('validation.undo');

    Route::get('/seniors/register', [BarangayController::class, 'registerSenior'])
        ->name('seniors.register');

    Route::post('/seniors/register', [BarangayController::class, 'storeSenior'])
        ->name('seniors.register.submit');

    Route::get('/seniors/{id}', [BarangayController::class, 'showSenior'])
        ->whereNumber('id')
        ->name('seniors.show');
    Route::post('/seniors/{id}/documents', [BarangayController::class, 'uploadSeniorDocument'])
        ->whereNumber('id')
        ->middleware('throttle:30,1')
        ->name('seniors.documents.upload');
    // Only the Barangay and the Encoder edit a senior's information; every change is logged.
    Route::get('/seniors/{id}/edit', [BarangayController::class, 'editSenior'])
        ->whereNumber('id')
        ->name('seniors.edit');
    Route::post('/seniors/{id}/edit', [BarangayController::class, 'updateSenior'])
        ->whereNumber('id')
        ->name('seniors.update');
    Route::get('/seniors/{id}/print', [BarangayController::class, 'printRegistrationForm'])
        ->whereNumber('id')
        ->name('seniors.print');

    Route::post('/seniors/{id}/allow-resubmission', [BarangayController::class, 'allowResubmission'])
        ->whereNumber('id')
        ->name('seniors.allow_resubmission');
    Route::post('/seniors/{id}/status', [BarangayController::class, 'updateRegistrationStatus'])
        ->whereNumber('id')
        ->name('seniors.status');
    Route::post('/seniors/{id}/pension-conditions', [BarangayController::class, 'updatePensionConditions'])
        ->whereNumber('id')
        ->name('seniors.pension_conditions');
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


