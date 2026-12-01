<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SeniorRegisterController;
use App\Http\Controllers\SeniorLoginController;
use App\Http\Controllers\SeniorPortalController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\EncoderController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\SystemAdminController;


/*
|--------------------------------------------------------------------------
| Public / Static Pages
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/services', function () {
    return view('services');
});

Route::get('/osca', function () {
    return view('osca');
});


/*
|--------------------------------------------------------------------------
| Messaging / Chat
|--------------------------------------------------------------------------
| Retained from OLD version because these routes are not present in NEW.
| Naka-protect na ngayon ng auth middleware — dati walang wala, kaya
| ma-a-access nang direkta kahit hindi naka-login.
|--------------------------------------------------------------------------
*/

// Admin — bukas sa lahat ng 4 na admin roles (Head/Encoder/Staff/Barangay)
Route::middleware('admin.role:head_admin,encoder,staff,barangay_admin')->group(function () {
    Route::get('/admin/messages', [AdminPortalController::class, 'chatInbox'])
        ->name('admin.chat.inbox');

    Route::get('/admin/messages/{id}', [AdminPortalController::class, 'chatShow'])
        ->name('admin.chat.show');

    Route::post('/admin/messages/{id}/reply', [AdminPortalController::class, 'chatReply'])
        ->name('admin.chat.reply');
});


// Senior
Route::middleware('senior.auth')->group(function () {
    Route::get('/senior/messages', [SeniorPortalController::class, 'seniorChatIndex'])
        ->name('senior.chat.index');

    Route::get('/senior/messages/compose', [SeniorPortalController::class, 'seniorChatCreate'])
        ->name('senior.chat.compose');

    Route::post('/senior/messages', [SeniorPortalController::class, 'seniorChatStore'])
        ->name('senior.chat.store');

    Route::get('/senior/messages/{id}', [SeniorPortalController::class, 'seniorChatShow'])
        ->name('senior.chat.show');

    Route::post('/senior/messages/{id}/reply', [SeniorPortalController::class, 'seniorChatReply'])
        ->name('senior.chat.reply');
});


/*
|--------------------------------------------------------------------------
| Senior Citizen — Register / Login (Guest)
|--------------------------------------------------------------------------
*/

Route::get('/senior/register', [SeniorRegisterController::class, 'create'])
    ->name('senior.register');

Route::post('/senior/register', [SeniorRegisterController::class, 'store'])
    ->name('senior.register.submit');

Route::get('/get-sitios/{barangay_id}', [SeniorRegisterController::class, 'getSitios'])
    ->name('get.sitios');

Route::get('/senior/login', [SeniorLoginController::class, 'showLoginForm'])
    ->name('senior.login.form');

Route::post('/senior/login', [SeniorLoginController::class, 'login'])
    ->name('senior.login');

Route::post('/senior/logout', [SeniorLoginController::class, 'logout'])
    ->name('senior.logout');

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
    ->group(function () {

        Route::get('/dashboard', [SeniorPortalController::class, 'dashboard'])
            ->name('senior.dashboard');

        Route::get('/profile', [SeniorPortalController::class, 'profile'])
            ->name('senior.profile');

        Route::get('/profile/edit', [SeniorPortalController::class, 'editProfileForm'])
            ->name('senior.profile.edit');

        Route::post('/profile/edit', [SeniorPortalController::class, 'updateProfile'])
            ->name('senior.profile.update');

        Route::get('/announcements', [SeniorPortalController::class, 'announcements'])
            ->name('senior.announcements');

        Route::match(['get', 'post'], '/services', [SeniorPortalController::class, 'services'])
            ->name('senior.services');

        Route::get('/about_osca', [SeniorPortalController::class, 'about_osca'])
            ->name('senior.about_osca');

        Route::get('/status-history', [SeniorPortalController::class, 'statusHistory'])
            ->name('senior.status_history');

        Route::get('/health-update', [SeniorPortalController::class, 'healthUpdateForm'])
            ->name('senior.health_update');

        Route::post('/health-update', [SeniorPortalController::class, 'healthUpdateSubmit'])
            ->name('senior.health_update.submit');
    });


/*
|--------------------------------------------------------------------------
| Admin Login
| Guest
| Shared by Head Admin, Encoder, Staff, Barangay Admin
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->name('admin.login.submit');

Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
    ->name('admin.logout');


/*
|--------------------------------------------------------------------------
| Legacy Logout Routes
|--------------------------------------------------------------------------
| Kept so existing links/buttons continue to work.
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
| SYSTEM ADMIN  (session role: system_admin)
|--------------------------------------------------------------------------
| Its own controller (SystemAdminController), separate from Head Admin's
| AdminPortalController. Sole job: manage accounts of every role —
| Senior, Head Admin, Encoder, Staff, Barangay Admin.
*/
Route::middleware('admin.role:system_admin')->prefix('admin/system')->name('admin.system.')->group(function () {
    Route::get('/dashboard', [SystemAdminController::class, 'dashboard'])->name('dashboard');

    // ---- 1. Manage Accounts ----
    Route::get('/accounts', [SystemAdminController::class, 'accountsIndex'])->name('accounts');
    Route::get('/accounts/create', [SystemAdminController::class, 'createAccountForm'])->name('accounts.create');
    Route::post('/accounts/store', [SystemAdminController::class, 'storeAccount'])->name('accounts.store');
    Route::get('/accounts/{id}/edit', [SystemAdminController::class, 'editAccountForm'])->name('accounts.edit');
    Route::post('/accounts/{id}/update', [SystemAdminController::class, 'updateAccount'])->name('accounts.update');
    Route::post('/accounts/{id}/toggle', [SystemAdminController::class, 'toggleAccountStatus'])->name('accounts.toggle');

    Route::post('/barangay-admin/{id}/activate', [SystemAdminController::class, 'activateBarangayAdmin'])->name('barangay_admin.activate');
    Route::post('/barangay-admin/{id}/deactivate', [SystemAdminController::class, 'deactivateBarangayAdmin'])->name('barangay_admin.deactivate');

    // ---- 2. Reset Password (its own module — works across all account types) ----
    Route::get('/reset-password', [SystemAdminController::class, 'resetPasswordIndex'])->name('reset_password');
    Route::post('/reset-password/{source}/{id}', [SystemAdminController::class, 'resetPassword'])->name('reset_password.submit');

    // ---- 3. System Activity ----
    Route::get('/activity', [SystemAdminController::class, 'activityIndex'])->name('activity');

    // ---- 4. Settings & Maintenance ----
    Route::get('/settings', [SystemAdminController::class, 'settingsIndex'])->name('settings');
    Route::post('/settings', [SystemAdminController::class, 'updateSettings'])->name('settings.update');
});


/*
|--------------------------------------------------------------------------
| HEAD ADMIN
| Session Role: head_admin
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:head_admin')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/dashboard', [AdminPortalController::class, 'headDashboard'])
        ->name('admin.head.dashboard');


    /*
    |--------------------------------------------------------------------------
    | Senior Citizen Management
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/seniors', [AdminPortalController::class, 'headSeniors'])
        ->name('admin.head.seniors');

    Route::get('/admin/seniors/{id}', [AdminPortalController::class, 'showSenior'])
        ->name('admin.seniors.show');

    Route::get('/admin/seniors/{id}/edit', [AdminPortalController::class, 'editSenior'])
        ->name('admin.seniors.edit');

    Route::post('/admin/seniors/{id}/update', [AdminPortalController::class, 'updateSenior'])
        ->name('admin.seniors.update');

    /*
    |--------------------------------------------------------------------------
    | Admin Accounts
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | Barangay Admin Management
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/barangay_admins', [AdminPortalController::class, 'barangayAdmins'])
        ->name('admin.head.barangay_admin');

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


    /*
    |--------------------------------------------------------------------------
    | Services
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/services', [AdminPortalController::class, 'servicesIndex'])
        ->name('admin.head.services');

    Route::post('/admin/services/store', [AdminPortalController::class, 'storeService'])
        ->name('admin.services.store');

    Route::post('/admin/services/{id}/status', [AdminPortalController::class, 'updateServiceStatus'])
        ->name('admin.services.updateStatus');

    Route::get('/admin/service-applications', [AdminPortalController::class, 'serviceApplications'])
        ->name('admin.services.applications');

    Route::post('/admin/services/approve/{id}', [AdminPortalController::class, 'approveApplication'])
        ->name('admin.services.approve');

    Route::post('/admin/services/reject/{id}', [AdminPortalController::class, 'rejectApplication'])
        ->name('admin.services.reject');

    Route::post('/admin/services/forward/{id}', [AdminPortalController::class, 'forwardApplication'])
        ->name('admin.services.forward');


    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/events', [AdminPortalController::class, 'events'])
        ->name('admin.head.events');

    Route::get('/admin/events/create', [AdminPortalController::class, 'createEvent'])
        ->name('admin.events.create');

    Route::post('/admin/events/store', [AdminPortalController::class, 'storeEvent'])
        ->name('admin.events.store');

    Route::get('/admin/events/{id}/edit', [AdminPortalController::class, 'editEvent'])
        ->name('admin.events.edit');

    Route::post('/admin/events/{id}/update', [AdminPortalController::class, 'updateEvent'])
        ->name('admin.events.update');

    Route::post('/admin/events/{id}/delete', [AdminPortalController::class, 'deleteEvent'])
        ->name('admin.events.delete');

    Route::get('/admin/events/{id}/assign', [AdminPortalController::class, 'assignBarangays'])
        ->name('admin.events.assign');

    Route::post('/admin/events/{id}/assign', [AdminPortalController::class, 'storeAssignBarangays'])
        ->name('admin.events.assign.store');

    Route::get('/admin/events/{id}/participants', [AdminPortalController::class, 'viewParticipants'])
        ->name('admin.events.participants');


    /*
    |--------------------------------------------------------------------------
    | Allowances
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/allowances', [AdminPortalController::class, 'allowances'])
        ->name('admin.head.allowances');

    Route::get('/admin/allowances/create', [AdminPortalController::class, 'createAllowance'])
        ->name('admin.head.allowances.create');

    Route::post('/admin/allowances/store', [AdminPortalController::class, 'storeAllowance'])
        ->name('admin.head.allowances.store');

    // New routes from NEW version
    Route::get('/admin/allowances/release/{id}', [AdminPortalController::class, 'viewAllowanceRelease'])
        ->name('admin.head.allowances.view');

    Route::get('/admin/allowances/{id}/edit', [AdminPortalController::class, 'editAllowance'])
        ->name('admin.head.allowances.edit');

    Route::post('/admin/allowances/{id}/update', [AdminPortalController::class, 'updateAllowance'])
        ->name('admin.head.allowances.update');

    Route::get('/admin/allowances/{id}/print', [AdminPortalController::class, 'printAllowance'])
        ->name('admin.head.allowances.print');

    Route::post('/admin/allowances/{id}/archive', [AdminPortalController::class, 'archiveAllowance'])
        ->name('admin.head.allowances.archive');

    Route::post('/admin/allowances/{id}/restore', [AdminPortalController::class, 'restoreAllowance'])
        ->name('admin.head.allowances.restore');


    /*
    |--------------------------------------------------------------------------
    | Announcements
    |--------------------------------------------------------------------------
    */

    Route::get('/head_admin/announcements', [AdminPortalController::class, 'announcements'])
        ->name('admin.head.announcements');

    Route::post('/admin/announcements/store', [AdminPortalController::class, 'storeAnnouncement'])
        ->name('admin.announcements.store');

    Route::get('/admin/announcements/{id}/edit', [AdminPortalController::class, 'editAnnouncement'])
        ->name('admin.announcements.edit');

    Route::post('/admin/announcements/{id}/update', [AdminPortalController::class, 'updateAnnouncement'])
        ->name('admin.announcements.update');

    Route::post('/admin/announcements/{id}/archive', [AdminPortalController::class, 'archiveAnnouncement'])
        ->name('admin.announcements.archive');


    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */

    Route::get('/admin/head/reports', [AdminPortalController::class, 'reports'])
        ->name('admin.head.reports');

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

    Route::get('/admin/reports/barangay', [AdminPortalController::class, 'reportBarangay'])
        ->name('admin.reports.barangay');

    Route::get('/admin/reports/services', [AdminPortalController::class, 'reportServices'])
        ->name('admin.reports.services');

    Route::get('/admin/reports/health', [AdminPortalController::class, 'reportHealth'])
        ->name('admin.reports.health');

    Route::get('/admin/reports/pdf/{id}', [AdminPortalController::class, 'reportPdf'])
        ->name('admin.reports.pdf');
});


/*
|--------------------------------------------------------------------------
| ENCODER
| Session Role: encoder
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:encoder')
    ->prefix('admin/encoder')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [EncoderController::class, 'dashboard'])
            ->name('admin.encoder.dashboard');


        /*
        |--------------------------------------------------------------------------
        | Senior Citizen Management
        |--------------------------------------------------------------------------
        */

        Route::get('/senior_management/senior-citizen-management', [EncoderController::class, 'seniorCitizenManagement'])
            ->name('admin.encoder.senior_management.senior_citizen_management');

        Route::get('/senior_management/register', [EncoderController::class, 'registerSenior'])
            ->name('admin.encoder.senior_management.register');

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

        Route::get('/senior_management/edit-pending', [EncoderController::class, 'editPending'])
            ->name('admin.encoder.senior_management.edit.pending');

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

        /*
        |--------------------------------------------------------------------------
        | Service Requests
        |--------------------------------------------------------------------------
        | Specific routes FIRST, then {id}
        |--------------------------------------------------------------------------
        */

        Route::get('/service_requests/request_receive', [EncoderController::class, 'requestsReceive'])
            ->name('admin.encoder.service_requests.requests.receive');

        Route::get('/service_requests/encoded_receive', [EncoderController::class, 'requestsEncoded'])
            ->name('admin.encoder.service_requests.requests.encode');

        Route::get('/service_requests/forwarded_receive', [EncoderController::class, 'requestsForwarded'])
            ->name('admin.encoder.service_requests.requests.forward');

        Route::get('/service_requests/{id}', [EncoderController::class, 'requestsShow'])
            ->name('admin.encoder.service_requests.show');

        Route::post('/service_requests/{id}/mark-encoded', [EncoderController::class, 'markEncoded'])
            ->name('admin.encoder.service_requests.mark_encoded');

        Route::post('/service_requests/{id}/mark-forwarded', [EncoderController::class, 'markForwarded'])
            ->name('admin.encoder.service_requests.mark_forwarded');


        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */

        Route::get('/reports/registration', [EncoderController::class, 'registrationReport'])
            ->name('admin.encoder.reports.registration');

        Route::get('/reports/senior-list', [EncoderController::class, 'seniorListReport'])
            ->name('admin.encoder.reports.senior.list');

        Route::get('/reports/daily-registration', [EncoderController::class, 'dailyRegistrationReport'])
            ->name('admin.encoder.reports.daily.registration');
    });


/*
|--------------------------------------------------------------------------
| STAFF
| Session Role: staff
|--------------------------------------------------------------------------
*/

Route::middleware('admin.role:staff')
    ->prefix('staff')
    ->group(function () {

        Route::get('/dashboard', [StaffController::class, 'dashboard'])
            ->name('staff.dashboard');


        /*
        |--------------------------------------------------------------------------
        | Event Management
        |--------------------------------------------------------------------------
        | View only
        |--------------------------------------------------------------------------
        */

        Route::get('/events', [StaffController::class, 'events'])
            ->name('staff.events');

        Route::get('/events/{id}/participants', [StaffController::class, 'viewParticipants'])
            ->name('staff.events.participants');

        Route::get('/announcements', [StaffController::class, 'announcements'])
            ->name('staff.announcements');

        Route::get('/messages', [StaffController::class, 'chatInbox'])
            ->name('staff.messages');

        Route::get('/messages/compose', [StaffController::class, 'chatCompose'])
            ->name('staff.messages.compose');

        Route::post('/messages/compose', [StaffController::class, 'chatComposeStore'])
            ->name('staff.messages.compose.store');

        Route::get('/messages/{id}', [StaffController::class, 'chatShow'])
            ->name('staff.messages.show');

        Route::post('/messages/{id}/reply', [StaffController::class, 'chatReply'])
            ->name('staff.messages.reply');


        /*
        |--------------------------------------------------------------------------
        | Attendance Management
        |--------------------------------------------------------------------------
        */

        Route::get('/attendance', [StaffController::class, 'selectEvent'])
            ->name('staff.attendance');

        Route::get('/attendance/{event}', [StaffController::class, 'markAttendance'])
            ->name('staff.attendance.mark');

        Route::post('/attendance/{event}/{participant}/present', [StaffController::class, 'markPresent'])
            ->name('staff.attendance.present');

        Route::post('/attendance/{event}/{participant}/absent', [StaffController::class, 'markAbsent'])
            ->name('staff.attendance.absent');

        Route::get('/attendance/{event}/report', [StaffController::class, 'attendanceReport'])
            ->name('staff.attendance.report');


        /*
        |--------------------------------------------------------------------------
        | Allowance Release Management
        |--------------------------------------------------------------------------
        */

        Route::get('/allowances', [StaffController::class, 'allowances'])
            ->name('staff.allowances');

        Route::post('/allowances/{id}/release', [StaffController::class, 'recordRelease'])
            ->name('staff.allowances.release');


        Route::get('/allowances/{id}/print', [StaffController::class, 'printAllowance'])
            ->name('staff.allowances.print');


        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */

        Route::get('/reports', [StaffController::class, 'reports'])
            ->name('staff.reports');

        Route::get('/reports/allowance', [StaffController::class, 'allowanceReport'])
            ->name('staff.reports.allowance');
    });


/*
|--------------------------------------------------------------------------
| BARANGAY ADMIN
| Session Role: barangay_admin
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

        Route::get('/applications', [BarangayController::class, 'applications'])
            ->name('applications');

        Route::get('/events', [BarangayController::class, 'events'])
            ->name('events');

        Route::get('/events/{id}/attendance', [BarangayController::class, 'eventAttendance'])
            ->name('events.attendance');

        Route::get('/reports', [BarangayController::class, 'reports'])
            ->name('reports');

        Route::get('/seniors/register', [BarangayController::class, 'registerSenior'])
            ->name('seniors.register');

        Route::post('/seniors/register', [BarangayController::class, 'storeSenior'])
            ->name('seniors.register.submit');

        // Walk-in document validation — required before Head Admin can
        // interview / give final approval.
        Route::post('/seniors/{id}/validate', [BarangayController::class, 'validateSenior'])
            ->name('seniors.validate');

        Route::post('/seniors/{id}/unvalidate', [BarangayController::class, 'unvalidateSenior'])
            ->name('seniors.unvalidate');
    });
