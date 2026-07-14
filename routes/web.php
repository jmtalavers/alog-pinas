<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardFeedController;
use App\Http\Controllers\EarthquakeModuleController;
use App\Http\Controllers\HomeFeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SafetyAssistantController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('feed', HomeFeedController::class)->name('home.feed');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('dashboard/feed', DashboardFeedController::class)->name('dashboard.feed');
    Route::get('monitoring/{module}', EarthquakeModuleController::class)->name('monitoring.module');
    Route::post('monitoring/ai-assistant/chat', SafetyAssistantController::class)
        ->middleware('throttle:10,1')
        ->name('monitoring.ai-assistant.chat');
});

require __DIR__.'/settings.php';
