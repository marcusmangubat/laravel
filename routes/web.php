<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\AccessRequestController as PublicAccessRequestController;
use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Admin\ComplaintShowController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailSettingsController;
use App\Http\Controllers\Admin\EmailAccountController;
use App\Http\Controllers\Admin\OfficeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\AccessRequestController as AdminAccessRequestController;
use App\Http\Controllers\Field\FieldDashboardController;
use App\Http\Controllers\Field\ComplaintController as FieldComplaintListController;
use App\Http\Controllers\Field\FieldComplaintController;
use App\Http\Controllers\Field\ReportController as FieldReportController;
use App\Http\Controllers\Field\SettingsController;

// {id} only matches numbers (must be declared before the routes that use it)
Route::pattern('id', '[0-9]+');

Route::redirect('/', '/login');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware(['nocache', 'guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');

    // Public access request form (field-office staff)
    Route::get('/request-access', [PublicAccessRequestController::class, 'create'])
        ->name('access.request');

    Route::post('/request-access', [PublicAccessRequestController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('access.request.store');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware(['auth', 'nocache'])
    ->name('logout');

Route::post('/password/reset', [PasswordResetController::class, 'handle'])
    ->middleware(['guest', 'throttle:password-reset'])
    ->name('password.reset.handle');

/*
|--------------------------------------------------------------------------
| Shared authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'nocache'])->group(function () {

    // Send the user to the dashboard that matches their role
    Route::get('/dashboard', function () {
        return match (auth()->user()->role) {
            'admin'        => redirect()->route('admin.dashboard'),
            'field_office' => redirect()->route('field.dashboard'),
            default        => abort(403),
        };
    })->name('dashboard');

    // Notification ids are UUIDs, so override the global numeric {id} pattern.
    // This pattern accepts both UUIDs and numeric ids.
    // NOTE: this action must return back() / redirect() if called via Inertia's router.
    Route::post('/notifications/{id}/open', [NotificationController::class, 'open'])
        ->where('id', '[0-9a-fA-F\-]+')
        ->name('notifications.open');
});

/*
|--------------------------------------------------------------------------
| Field office routes (/field/*)
|--------------------------------------------------------------------------
| Active user / active office checks live in the 'field' middleware.
| If 'field.office' is a separate middleware, use:
| ['auth', 'nocache', 'field', 'field.office']
*/

Route::middleware(['auth', 'nocache', 'field'])
    ->prefix('field')
    ->name('field.')
    ->group(function () {

        // Dashboard & notifications
        Route::get('/dashboard', [FieldDashboardController::class, 'index'])->name('dashboard');

        // Must return back()/redirect() when called with Inertia's router
        Route::post('/notifications/read', [NotificationController::class, 'readAll'])
            ->name('notifications.read');

        // Complaints list & create
        Route::get('/complaints', [FieldComplaintListController::class, 'index'])->name('complaints');
        Route::post('/complaints', [FieldComplaintListController::class, 'store'])->name('complaints.store');

        // Reports
        Route::get('/reports', [FieldReportController::class, 'index'])->name('reports');          // Inertia page
        Route::get('/reports/data', [FieldReportController::class, 'data'])->name('reports.data');  // JSON -> use axios/fetch
        Route::get('/reports/export', [FieldReportController::class, 'export'])->name('reports.export'); // file -> use <a href>

        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/settings/password', [SettingsController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->name('settings.password');

        // Complaint view, edit, and workflow actions
        Route::controller(FieldComplaintController::class)->group(function () {
            Route::get('complaints/{id}', 'show')->name('complaints.show');
            Route::post('complaints/{id}/acknowledge', 'acknowledge')->name('complaints.acknowledge');
            Route::post('complaints/{id}/status', 'status')->name('complaints.status');
            Route::post('complaints/{id}/update', 'postUpdate')->name('complaints.update');
            Route::put('complaints/{id}', 'edit')->name('complaints.edit');
            Route::delete('complaints/{id}', 'destroy')->name('complaints.destroy');

            // File stream -> use <a href>, not Inertia
            Route::get('documents/{id}', 'document')->name('documents.show');
        });
    });

/*
|--------------------------------------------------------------------------
| Admin routes (/admin/*)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'nocache', 'admin'])
    ->prefix('admin')
    ->group(function () {

        // Dashboard & notifications
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::post('/notifications/read', [NotificationController::class, 'readAll'])
            ->name('admin.notifications.read');

        // Complaints: list & create
        Route::get('/complaints', [AdminComplaintController::class, 'index'])->name('complaints');
        Route::post('/complaints', [AdminComplaintController::class, 'store'])->name('complaints.store');

        // Complaints: view, edit, delete, and workflow actions
        Route::controller(ComplaintShowController::class)->group(function () {
            Route::get('complaints/{id}', 'show')->name('admin.complaints.show');
            Route::put('complaints/{id}', 'update')->name('admin.complaints.update');
            Route::delete('complaints/{id}', 'destroy')->name('admin.complaints.destroy');

            Route::post('complaints/{id}/status', 'status')->name('admin.complaints.status');
            Route::post('complaints/{id}/assign', 'assign')->name('admin.complaints.assign');
            Route::post('complaints/{id}/updates', 'postUpdate')->name('admin.complaints.updates');

            // File stream -> use <a href>, not Inertia
            Route::get('documents/{id}', 'document')->name('admin.documents.show');
        });

        // Office directory
        Route::get('/offices', [OfficeController::class, 'index'])->name('admin.offices');

        // Email settings
        Route::get('/email-settings', [EmailSettingsController::class, 'index'])
            ->name('admin.email-settings');
        Route::put('/email-settings', [EmailSettingsController::class, 'update'])
            ->name('admin.email-settings.update');
        Route::post('/email-settings/test', [EmailSettingsController::class, 'sendTestEmail'])
            ->name('admin.email-settings.test');

        // Gmail account management
        // These must return back()/redirect() when called with Inertia's router.
        Route::prefix('email-accounts')->controller(EmailAccountController::class)->group(function () {
            Route::post('/', 'store')->name('admin.email-accounts.store');
            Route::post('/{account}/toggle', 'toggle')->name('admin.email-accounts.toggle');
            Route::post('/{account}/move', 'move')->name('admin.email-accounts.move');
            Route::post('/{account}/reset', 'reset')->name('admin.email-accounts.reset');
            Route::post('/{account}/test', 'test')->name('admin.email-accounts.test');
            Route::put('/{account}', 'update')->name('admin.email-accounts.update');
            Route::delete('/{account}', 'destroy')->name('admin.email-accounts.destroy');
        });

        // Users
        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::patch('/users/{id}/status', [UserController::class, 'updateStatus'])->name('admin.users.status');

        // Access requests (review, approve, reject)
        Route::get('/access-requests/pending', [AdminAccessRequestController::class, 'pending'])
            ->name('admin.access-requests.pending');   // JSON? -> use axios/fetch
        Route::post('/access-requests/{id}/approve', [AdminAccessRequestController::class, 'approve'])
            ->name('admin.access-requests.approve');
        Route::post('/access-requests/{id}/reject', [AdminAccessRequestController::class, 'reject'])
            ->name('admin.access-requests.reject');

        // Audit trail
        Route::get('/audit', [AuditController::class, 'index'])->name('admin.audit.index');

        // Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');          // Inertia page
        Route::get('/reports/data', [ReportController::class, 'data'])->name('admin.reports.data'); // JSON -> use axios/fetch
        Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export'); // file -> use <a href>
    });