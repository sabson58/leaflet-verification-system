<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeafletController;
use App\Http\Controllers\Admin\LeafletQrController;
use App\Http\Controllers\Admin\LeafletWorkflowController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerificationLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public verification portal (no account required)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');

Route::middleware('throttle:verification')->group(function () {
    Route::get('/verify', [PublicController::class, 'verifyReference'])->name('verify.reference');
    Route::get('/v/{token}', [PublicController::class, 'verifyToken'])->name('verify.token')->where('token', '[A-Za-z0-9_\-]+');
    Route::get('/v/{token}/document', [PublicController::class, 'document'])->name('verify.document')->where('token', '[A-Za-z0-9_\-]+');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Administration (authenticated, active accounts, permission-gated)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'permission:dashboard.view'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Leaflets
    Route::get('/approvals', [LeafletWorkflowController::class, 'queue'])->name('approvals.index');
    Route::post('/leaflets/archived/{uuid}/restore', [LeafletController::class, 'unarchive'])->name('leaflets.unarchive');
    Route::resource('leaflets', LeafletController::class);
    Route::prefix('leaflets/{leaflet}')->name('leaflets.')->group(function () {
        Route::get('/document', [LeafletController::class, 'document'])->name('document');

        Route::post('/submit', [LeafletWorkflowController::class, 'submit'])->name('submit');
        Route::post('/approve', [LeafletWorkflowController::class, 'approve'])->name('approve');
        Route::post('/reject', [LeafletWorkflowController::class, 'reject'])->name('reject');
        Route::post('/request-correction', [LeafletWorkflowController::class, 'requestCorrection'])->name('request-correction');
        Route::post('/revoke', [LeafletWorkflowController::class, 'revoke'])->name('revoke');
        Route::post('/restore', [LeafletWorkflowController::class, 'restore'])->name('restore');
        Route::post('/replace-document', [LeafletWorkflowController::class, 'replaceDocument'])->name('replace-document');

        Route::get('/qr.png', [LeafletQrController::class, 'image'])->name('qr.image');
        Route::get('/qr/download', [LeafletQrController::class, 'download'])->name('qr.download');
        Route::get('/qr/labels', [LeafletQrController::class, 'labels'])->name('qr.labels');
        Route::get('/qr/certificate', [LeafletQrController::class, 'certificate'])->name('qr.certificate');
        Route::post('/qr/generate', [LeafletQrController::class, 'generate'])->name('qr.generate');
        Route::post('/qr/regenerate', [LeafletQrController::class, 'regenerate'])->name('qr.regenerate');
    });

    // Verification history
    Route::get('/verifications', [VerificationLogController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{verification}', [VerificationLogController::class, 'show'])->name('verifications.show');

    // Categories
    Route::middleware('permission:categories.manage')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    // Staff management
    Route::middleware('permission:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except('destroy');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
    });

    // Roles & permissions
    Route::middleware('permission:roles.manage')->group(function () {
        Route::resource('roles', RoleController::class)->except('show');
    });

    // Audit logs
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('/audit-logs', [ActivityLogController::class, 'index'])->name('audit.index');
        Route::get('/audit-logs/{activity}', [ActivityLogController::class, 'show'])->name('audit.show');
    });

    // Reports
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{type}/csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/{type}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    });

    // Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
