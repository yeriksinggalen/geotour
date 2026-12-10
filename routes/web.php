<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CctvController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WebGisController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Shared authenticated access (all 4 roles)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/webgis', [WebGisController::class, 'index'])->name('webgis.index');
    Route::get('/api/webgis/geojson', [WebGisController::class, 'geojson'])
        ->middleware('throttle:api-geodata')
        ->name('webgis.geojson');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    Route::post('/notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('/cctv/{camera}/snapshot', [CctvController::class, 'snapshot'])
        ->middleware('throttle:api-geodata')
        ->whereNumber('camera')
        ->name('cctv.snapshot');
    Route::get('/cctv/{camera}/hls.m3u8', [CctvController::class, 'hlsPlaylist'])
        ->middleware('throttle:cctv-stream')
        ->whereNumber('camera')
        ->name('cctv.hls');
    Route::get('/cctv/{camera}/hls-segment', [CctvController::class, 'hlsSegment'])
        ->middleware('throttle:cctv-stream')
        ->whereNumber('camera')
        ->name('cctv.hls-segment');

    // Destinations & Spatial Features
    Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
    Route::get('/destinations/{destination}', [DestinationController::class, 'show'])
        ->whereNumber('destination')
        ->name('destinations.show');

    Route::middleware('role:'.implode(',', [
        Role::ADMINISTRATOR,
        Role::SPATIAL_ANALYST,
        Role::DESTINATION_MANAGER,
    ]))->group(function () {
        Route::post('/destinations', [DestinationController::class, 'store'])->name('destinations.store');
        Route::put('/destinations/{destination}', [DestinationController::class, 'update'])->name('destinations.update');
        Route::post('/destinations/{destination}/features', [DestinationController::class, 'storeFeature'])->name('destinations.features.store');
        Route::delete('/features/{feature}', [DestinationController::class, 'destroyFeature'])->name('features.destroy');
        Route::post('/destinations/{destination}/visits', [DestinationController::class, 'storeVisit'])->name('destinations.visits.store');
        Route::post('/destinations/{destination}/cameras', [CctvController::class, 'store'])->name('destinations.cameras.store');
        Route::post('/cctv/{camera}/sync', [CctvController::class, 'sync'])->whereNumber('camera')->name('cctv.sync');
        Route::delete('/cameras/{camera}', [CctvController::class, 'destroy'])->name('cameras.destroy');
    });

    // Spatial & AHP Analysis
    Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis.index');
    Route::get('/analysis/{analysisRun}', [AnalysisController::class, 'show'])
        ->whereNumber('analysisRun')
        ->name('analysis.show');

    Route::middleware('role:'.Role::SPATIAL_ANALYST)->group(function () {
        Route::post('/analysis/run', [AnalysisController::class, 'run'])->name('analysis.run');
        Route::post('/analysis/ahp-preview', [AnalysisController::class, 'previewAhp'])
            ->middleware('throttle:api-geodata')
            ->name('analysis.ahp-preview');
    });

    // DSS Planning & Approval
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/{plan}', [PlanController::class, 'show'])
        ->whereNumber('plan')
        ->name('plans.show');

    Route::middleware('role:'.Role::DESTINATION_MANAGER)->group(function () {
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::post('/plans/{plan}/actions', [PlanController::class, 'storeAction'])->name('plans.actions.store');
        Route::delete('/plans/{plan}/actions/{action}', [PlanController::class, 'destroyAction'])->name('plans.actions.destroy');
        Route::post('/plans/{plan}/submit', [PlanController::class, 'submit'])->name('plans.submit');
    });

    Route::middleware('role:'.Role::DECISION_MAKER)->group(function () {
        Route::post('/plans/{plan}/decision', [PlanController::class, 'decide'])->name('plans.decide');
    });

    // Monitoring & Evaluation
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::middleware('role:'.implode(',', [
        Role::DESTINATION_MANAGER,
        Role::SPATIAL_ANALYST,
    ]))->group(function () {
        Route::post('/monitoring', [MonitoringController::class, 'store'])->name('monitoring.store');
    });

    // Administration & Audit (Administrator only)
    Route::middleware('role:'.Role::ADMINISTRATOR)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::get('/audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs.index');
    });
});
