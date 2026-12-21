<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BillingRunController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\CorrespondenceController;
use App\Http\Controllers\DarkModeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OneTimeFeeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SepaExportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SystemUpdateController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Setup wizard (only reachable until the installation is finished, see RedirectToInstaller)
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'requirements'])->name('index');
    Route::post('/', [InstallController::class, 'acceptRequirements'])->name('requirements');
    Route::middleware('install.step:database')->group(function () {
        Route::get('/database', [InstallController::class, 'database'])->name('database');
        Route::post('/database', [InstallController::class, 'storeDatabase'])->name('database.store');
        Route::post('/database/manual', [InstallController::class, 'confirmManualConfig'])->name('database.manual');
    });
    Route::middleware('install.step:club')->group(function () {
        Route::get('/club', [InstallController::class, 'club'])->name('club');
        Route::post('/club', [InstallController::class, 'storeClub'])->name('club.store');
    });
    Route::middleware('install.step:admin')->group(function () {
        Route::get('/admin', [InstallController::class, 'admin'])->name('admin');
        Route::post('/admin', [InstallController::class, 'storeAdmin'])->name('admin.store');
    });
});

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Public: the license notices of the shipped components (like an imprint, no login)
Route::get('/lizenzen', [LicenseController::class, 'index'])->name('licenses');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dark Mode
    Route::post('/dark-mode/toggle', [DarkModeController::class, 'toggle'])->name('dark-mode.toggle');

    // Club master data
    Route::middleware('permission:club.edit')->group(function () {
        Route::get('/club', [ClubController::class, 'edit'])->name('club.edit');
        Route::put('/club', [ClubController::class, 'update'])->name('club.update');
    });

    // System settings
    Route::get('/settings', [SettingController::class, 'edit'])->middleware('permission:settings.view')->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('permission:settings.edit')->name('settings.update');

    // User management
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
    });

    // Changing role permissions is an edit operation, viewing is not enough
    Route::middleware('permission:users.edit')->group(function () {
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:users.create')->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
    });

    Route::middleware('permission:users.edit')->group(function () {
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}', [UserController::class, 'update']);
    });

    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->middleware('permission:users.delete')
        ->name('users.destroy');

    // Department management
    Route::middleware('permission:departments.view')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::get('/departments/{department}/fee-structures', [FeeStructureController::class, 'index'])->name('departments.fee-structures.index');
    });

    Route::middleware('permission:departments.create')->group(function () {
        Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/fee-structures/create', [FeeStructureController::class, 'create'])->name('departments.fee-structures.create');
        Route::post('/departments/{department}/fee-structures', [FeeStructureController::class, 'store'])->name('departments.fee-structures.store');
    });

    Route::middleware('permission:departments.edit')->group(function () {
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::get('/departments/{department}/fee-structures/{feeStructure}/edit', [FeeStructureController::class, 'edit'])->name('departments.fee-structures.edit')
            ->scopeBindings();
        Route::put('/departments/{department}/fee-structures/{feeStructure}', [FeeStructureController::class, 'update'])->name('departments.fee-structures.update')
            ->scopeBindings();
    });

    Route::middleware('permission:departments.delete')->group(function () {
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::delete('/departments/{department}/fee-structures/{feeStructure}', [FeeStructureController::class, 'destroy'])->name('departments.fee-structures.destroy')
            ->scopeBindings();
    });

    // Member management
    Route::middleware('permission:members.create')->group(function () {
        Route::get('/members/create', [MemberController::class, 'create'])->name('members.create');
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
    });

    // Registered before the wildcard member routes below
    Route::get('/members/export', [MemberController::class, 'export'])
        ->middleware('permission:members.export')
        ->name('members.export');

    Route::middleware('permission:members.view')->group(function () {
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
    });

    Route::middleware('permission:members.edit')->group(function () {
        Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
    });

    Route::delete('/members/{member}', [MemberController::class, 'destroy'])
        ->middleware('permission:members.delete')
        ->name('members.destroy');

    // One-time fees
    Route::middleware('permission:one_time_fees.create')->group(function () {
        Route::get('/one-time-fees/create', [OneTimeFeeController::class, 'create'])->name('one-time-fees.create');
        Route::post('/one-time-fees', [OneTimeFeeController::class, 'store'])->name('one-time-fees.store');
    });

    Route::middleware('permission:one_time_fees.view')->group(function () {
        Route::get('/one-time-fees', [OneTimeFeeController::class, 'index'])->name('one-time-fees.index');
    });

    Route::middleware('permission:one_time_fees.edit')->group(function () {
        Route::get('/one-time-fees/{oneTimeFee}/edit', [OneTimeFeeController::class, 'edit'])->name('one-time-fees.edit');
        Route::put('/one-time-fees/{oneTimeFee}', [OneTimeFeeController::class, 'update'])->name('one-time-fees.update');
    });

    Route::delete('/one-time-fees/{oneTimeFee}', [OneTimeFeeController::class, 'destroy'])
        ->middleware('permission:one_time_fees.delete')
        ->name('one-time-fees.destroy');

    // Billing runs
    Route::middleware('permission:billing.run')->group(function () {
        Route::get('/billing-runs/create', [BillingRunController::class, 'create'])->name('billing-runs.create');
        Route::post('/billing-runs', [BillingRunController::class, 'store'])->name('billing-runs.store');
        Route::post('/billing-runs/{billingRun}/preview', [BillingRunController::class, 'preview'])->name('billing-runs.preview');
        Route::post('/billing-runs/{billingRun}/execute', [BillingRunController::class, 'execute'])->name('billing-runs.execute');
        Route::post('/billing-runs/{billingRun}/cancel', [BillingRunController::class, 'cancel'])->name('billing-runs.cancel');
    });

    Route::middleware('permission:billing.confirm')->group(function () {
        Route::post('/billing-runs/{billingRun}/confirm', [BillingRunController::class, 'confirm'])->name('billing-runs.confirm');
    });

    Route::middleware('permission:billing.view')->group(function () {
        Route::get('/billing-runs', [BillingRunController::class, 'index'])->name('billing-runs.index');
        Route::get('/billing-runs/{billingRun}', [BillingRunController::class, 'show'])->name('billing-runs.show');
        Route::get('/billing-runs/{billingRun}/invoices', [BillingRunController::class, 'invoices'])->name('billing-runs.invoices');
        Route::get('/billing-runs/{billingRun}/invoices/{invoice}', [BillingRunController::class, 'showInvoice'])->name('billing-runs.invoice-detail')
            ->scopeBindings();
    });

    // SEPA exports
    Route::middleware('permission:billing.export')->group(function () {
        Route::post('/billing-runs/{billingRun}/sepa-export', [SepaExportController::class, 'generate'])->name('billing-runs.sepa-export');
        Route::patch('/sepa-exports/{sepaExport}/status', [SepaExportController::class, 'updateStatus'])->name('sepa-exports.update-status');
        // The file contains the IBANs of all members, so it needs the export permission, not just view
        Route::get('/sepa-exports/{sepaExport}/download', [SepaExportController::class, 'download'])->name('sepa-exports.download');
    });

    Route::middleware('permission:billing.view')->group(function () {
        Route::get('/sepa-exports', [SepaExportController::class, 'index'])->name('sepa-exports.index');
        Route::get('/sepa-exports/{sepaExport}', [SepaExportController::class, 'show'])->name('sepa-exports.show');
    });

    // Templates
    Route::middleware('permission:templates.create')->group(function () {
        Route::get('/templates/create', [TemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    });

    Route::middleware('permission:templates.view')->group(function () {
        Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
        Route::get('/templates/{template}', [TemplateController::class, 'show'])->name('templates.show');
    });

    Route::middleware('permission:templates.edit')->group(function () {
        Route::get('/templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    });

    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])
        ->middleware('permission:templates.delete')
        ->name('templates.destroy');

    // Correspondence
    Route::middleware('permission:correspondence.create')->group(function () {
        Route::get('/correspondence/create', [CorrespondenceController::class, 'create'])->name('correspondence.create');
        Route::post('/correspondence', [CorrespondenceController::class, 'store'])->name('correspondence.store');
        Route::post('/correspondence/preview', [CorrespondenceController::class, 'preview'])->name('correspondence.preview');
        Route::get('/correspondence/load-template/{template}', [CorrespondenceController::class, 'loadTemplate'])->name('correspondence.load-template');
    });

    Route::middleware('permission:correspondence.send')->group(function () {
        Route::post('/correspondence/{correspondence}/send', [CorrespondenceController::class, 'send'])->name('correspondence.send');
    });

    Route::middleware('permission:correspondence.view')->group(function () {
        Route::get('/correspondence', [CorrespondenceController::class, 'index'])->name('correspondence.index');
        Route::get('/correspondence/{correspondence}', [CorrespondenceController::class, 'show'])->name('correspondence.show');
        Route::get('/correspondence/{correspondence}/download-pdf', [CorrespondenceController::class, 'downloadPdf'])->name('correspondence.download-pdf');
    });

    // Audit log
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    });

    // System update (administrators only; the finish routes work while the update is half done)
    Route::middleware('role:admin')->group(function () {
        Route::get('/system/update/finish', [SystemUpdateController::class, 'finishForm'])->name('update.finish');
        Route::post('/system/update/finish', [SystemUpdateController::class, 'finish'])->name('update.finish.run');
    });
    Route::middleware('permission:system.update')->prefix('system/update')->name('system-update.')->group(function () {
        Route::get('/', [SystemUpdateController::class, 'index'])->name('index');
        Route::post('/', [SystemUpdateController::class, 'upload'])->name('upload');
        Route::get('/{id}', [SystemUpdateController::class, 'preview'])->where('id', '[a-f0-9]{32}')->name('preview');
        Route::post('/{id}', [SystemUpdateController::class, 'apply'])->where('id', '[a-f0-9]{32}')->name('apply');
        Route::delete('/{id}', [SystemUpdateController::class, 'discard'])->where('id', '[a-f0-9]{32}')->name('discard');
    });

    // Documents
    Route::middleware('permission:members.edit')->group(function () {
        Route::post('/members/{member}/documents', [DocumentController::class, 'store'])->name('members.documents.store');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });

    Route::middleware('permission:members.view')->group(function () {
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    });
});

require __DIR__.'/auth.php';
