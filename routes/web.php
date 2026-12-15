<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PraMonitoringController;
use App\Http\Controllers\ReMonitoringController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TemuanGeraiController;
use App\Http\Middleware\EnsureAllowedMarsLiteRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('monitoring.select-gerai')
        : redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', EnsureAllowedMarsLiteRole::class])->group(function () {
    Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
    Route::post('/sync/ping', [SyncController::class, 'ping'])->name('sync.ping');
    Route::post('/sync/pull', [SyncController::class, 'pullMaster'])->name('sync.pull');
    Route::post('/sync/push', [SyncController::class, 'pushReports'])->name('sync.push');

    // Pengaturan API Key (Admin)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/api-key', [SettingsController::class, 'saveApiKey'])->name('settings.save-key');
    Route::post('/settings/api-key/delete', [SettingsController::class, 'deleteApiKey'])->name('settings.delete-key');

    // AI Cek Typo & Lengkapi Temuan
    Route::post('/ai/check-typo', [AiController::class, 'checkTypo'])->middleware('throttle:20,1');
    Route::post('/ai/complete-findings', [AiController::class, 'completeFindings'])->middleware('throttle:20,1');

    // Temuan Gerai per-laporan
    Route::get('/temuan-gerai/foto/{photo}', [TemuanGeraiController::class, 'foto']);
    Route::get('/temuan-gerai/{type}/{report}', [TemuanGeraiController::class, 'list'])
        ->whereIn('type', ['monitoring', 'pra-monitoring', 're-monitoring']);
    Route::post('/temuan-gerai/{type}/{report}/block', [TemuanGeraiController::class, 'storeBlock'])
        ->whereIn('type', ['monitoring', 'pra-monitoring', 're-monitoring']);
    Route::post('/temuan-gerai/{type}/{report}/photo', [TemuanGeraiController::class, 'storePhoto'])
        ->whereIn('type', ['monitoring', 'pra-monitoring', 're-monitoring']);
    Route::patch('/temuan-gerai/block/{block}', [TemuanGeraiController::class, 'updateBlock']);
    Route::delete('/temuan-gerai/photo/{photo}', [TemuanGeraiController::class, 'destroyPhoto']);
    Route::delete('/temuan-gerai/block/{block}', [TemuanGeraiController::class, 'destroyBlock']);

    // Monitoring, Pra-Monitoring, Re-Monitoring
    foreach ([
        'monitoring' => MonitoringController::class,
        'pra-monitoring' => PraMonitoringController::class,
        're-monitoring' => ReMonitoringController::class,
    ] as $prefix => $controller) {
        Route::get("/{$prefix}", [$controller, 'selectGerai'])->name("{$prefix}.select-gerai");
        Route::post("/{$prefix}/{report}/start-edit", [$controller, 'startEdit']);
        Route::get("/{$prefix}/checkin/{gerai}", [$controller, 'checkinForm']);
        Route::post("/{$prefix}/checkin/{gerai}", [$controller, 'doCheckin']);
        Route::get("/{$prefix}/{report}/assessment", [$controller, 'assessment']);
        Route::get("/{$prefix}/{report}/assessment/{category}/form", [$controller, 'assessmentForm']);
        Route::post("/{$prefix}/{report}/assessment/{category}/form", [$controller, 'saveAssessmentForm']);
        Route::post("/{$prefix}/{report}/submit", [$controller, 'submit']);
        Route::post("/{$prefix}/{report}/cancel", [$controller, 'cancelAssessment']);
        Route::get("/{$prefix}/{report}/temuan", [$controller, 'temuanForm']);
        Route::post("/{$prefix}/{report}/temuan", [$controller, 'saveTemuan']);
        Route::get("/{$prefix}/{report}", [$controller, 'show']);
        Route::get("/{$prefix}/{report}/pdf", [$controller, 'pdf']);
        Route::put("/{$prefix}/{report}/info", [$controller, 'updateInfo']);
        Route::delete("/{$prefix}/{report}", [$controller, 'destroy']);
    }
});
