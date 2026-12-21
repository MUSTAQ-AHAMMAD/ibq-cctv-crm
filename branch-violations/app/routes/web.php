<?php

use App\Http\Controllers\AdminCameraController;
use App\Http\Controllers\AdminIntakeController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\AdminOrgController;
use App\Http\Controllers\AdminPenaltyController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminSlaController;
use App\Http\Controllers\AdminWorkflowController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PenaltyController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\ViolationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/dashboard'));
Route::get('/lang/{lang}', [AuthController::class, 'lang'])->name('lang');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/violations', [ViolationController::class, 'index'])->name('violations.index');
    Route::get('/violations/create', [ViolationController::class, 'create'])->name('violations.create');
    Route::post('/violations', [ViolationController::class, 'store'])->name('violations.store');
    Route::get('/violations/{violation}', [ViolationController::class, 'show'])->name('violations.show');
    Route::post('/violations/{violation}/{action}', [ViolationController::class, 'transition'])
        ->where('action', '[a-z][a-z0-9_]*')->name('violations.transition');
    Route::get('/evidence/{evidence}', EvidenceController::class)->name('evidence.show');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->middleware('throttle:20,1')->name('analytics.export');
    Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
    Route::view('/releases', 'releases')->name('releases');
    Route::get('/map', [MapController::class, 'index'])->name('map');
    Route::get('/branches/{id}', [MapController::class, 'branch'])->whereNumber('id')->name('branches.show');

    Route::get('/penalties', [PenaltyController::class, 'index'])->name('penalties.index');
    Route::get('/penalties/branches/{id}', [PenaltyController::class, 'branch'])->whereNumber('id')->name('penalties.branch');

    Route::middleware('role:admin')->prefix('admin/penalties')->name('admin.penalties.')->group(function () {
        Route::get('/', [AdminPenaltyController::class, 'edit'])->name('edit');
        Route::put('/types', [AdminPenaltyController::class, 'updateTypes'])->name('types');
        Route::put('/levels', [AdminPenaltyController::class, 'updateLevels'])->name('levels');
        Route::post('/levels', [AdminPenaltyController::class, 'storeLevel'])->name('levels.store');
        Route::delete('/levels/{level}', [AdminPenaltyController::class, 'destroyLevel'])->name('levels.destroy');
        Route::post('/rules', [AdminPenaltyController::class, 'storeRule'])->name('rules.store');
        Route::post('/rules/{rule}/toggle', [AdminPenaltyController::class, 'toggleRule'])->name('rules.toggle');
        Route::delete('/rules/{rule}', [AdminPenaltyController::class, 'destroyRule'])->name('rules.destroy');
        Route::post('/adjust', [AdminPenaltyController::class, 'adjust'])->name('adjust');
    });

    Route::middleware('role:monitor,reviewer,manager,admin')->prefix('triage')->name('triage.')->group(function () {
        Route::get('/', [TriageController::class, 'index'])->name('index');
        Route::get('/board/{by}/{id}', [TriageController::class, 'board'])->whereNumber('id')->name('board');
        Route::get('/detections/{detection}', [TriageController::class, 'show'])->name('show');
        Route::post('/detections/{id}/escalate', [TriageController::class, 'escalate'])->whereNumber('id')->name('escalate');
        Route::post('/detections/{id}/dismiss', [TriageController::class, 'dismiss'])->whereNumber('id')->name('dismiss');
        Route::get('/media/{media}', [TriageController::class, 'media'])->name('media');
    });

    Route::get('/live', [LiveController::class, 'index'])->middleware('role:monitor,reviewer,manager,admin')->name('live');

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/cameras', [AdminCameraController::class, 'index'])->name('admin.cameras.index');
        Route::post('/cameras', [AdminCameraController::class, 'store'])->name('admin.cameras.store');
        Route::put('/cameras/{camera}', [AdminCameraController::class, 'update'])->name('admin.cameras.update');
        Route::get('/intake', [AdminIntakeController::class, 'index'])->name('admin.intake.index');
        Route::post('/intake', [AdminIntakeController::class, 'store'])->name('admin.intake.store');
        Route::post('/intake/{key}/toggle', [AdminIntakeController::class, 'toggle'])->name('admin.intake.toggle');
        Route::get('/org', [AdminOrgController::class, 'index'])->name('admin.org.index');
        Route::post('/org/companies', [AdminOrgController::class, 'storeCompany'])->name('admin.org.companies.store');
        Route::put('/org/companies/{company}', [AdminOrgController::class, 'updateCompany'])->name('admin.org.companies.update');
        Route::post('/org/regions', [AdminOrgController::class, 'storeRegion'])->name('admin.org.regions.store');
        Route::put('/org/regions/{region}', [AdminOrgController::class, 'updateRegion'])->name('admin.org.regions.update');
        Route::post('/org/branches', [AdminOrgController::class, 'storeBranch'])->name('admin.org.branches.store');
        Route::put('/org/branches/{branch}', [AdminOrgController::class, 'updateBranch'])->name('admin.org.branches.update');
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
    });

    Route::middleware('role:admin')->prefix('admin/workflow')->name('admin.workflow.')->group(function () {
        Route::get('/', [AdminWorkflowController::class, 'edit'])->name('edit');
        Route::put('/statuses', [AdminWorkflowController::class, 'updateStatuses'])->name('statuses');
        Route::post('/statuses', [AdminWorkflowController::class, 'storeStatus'])->name('statuses.store');
        Route::delete('/statuses/{status}', [AdminWorkflowController::class, 'destroyStatus'])->name('statuses.destroy');
        Route::put('/transitions', [AdminWorkflowController::class, 'updateTransitions'])->name('transitions');
        Route::post('/transitions', [AdminWorkflowController::class, 'storeTransition'])->name('transitions.store');
        Route::delete('/transitions/{transition}', [AdminWorkflowController::class, 'destroyTransition'])->name('transitions.destroy');
    });

    Route::middleware('role:admin')->prefix('admin/sla')->name('admin.sla.')->group(function () {
        Route::get('/', [AdminSlaController::class, 'edit'])->name('edit');
        Route::put('/rules', [AdminSlaController::class, 'updateRules'])->name('rules');
        Route::put('/steps', [AdminSlaController::class, 'updateSteps'])->name('steps');
        Route::post('/steps', [AdminSlaController::class, 'storeStep'])->name('steps.store');
        Route::delete('/steps/{step}', [AdminSlaController::class, 'destroyStep'])->name('steps.destroy');
        Route::post('/holidays', [AdminSlaController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [AdminSlaController::class, 'destroyHoliday'])->name('holidays.destroy');
    });
});
