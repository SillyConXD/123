<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/dashboard'));

// Main pages - разделение на контексты
Route::get('/dashboard', [\App\Http\Controllers\Web\HomeController::class, 'show'])->name('dashboard');
Route::get('/iss', [\App\Http\Controllers\Space\IssDataController::class, 'display'])->name('iss');
Route::get('/osdr', [\App\Http\Controllers\Space\OsdrDataController::class, 'display'])->name('osdr');
Route::get('/telemetry', [\App\Http\Controllers\Data\TelemetryDataController::class, 'show'])->name('telemetry.index');
Route::get('/telemetry/export', [\App\Http\Controllers\Data\TelemetryDataController::class, 'exportToXlsx'])->name('telemetry.export');

// API endpoints
Route::get('/api/iss/last', [\App\Http\Controllers\Api\RustApiProxyController::class, 'getLastIssData']);
Route::get('/api/iss/trend', [\App\Http\Controllers\Api\RustApiProxyController::class, 'getIssTrend']);
Route::get('/api/iss/points', [\App\Http\Controllers\Api\RustApiProxyController::class, 'getIssPoints']);
Route::get('/api/jwst/feed', [\App\Http\Controllers\Web\HomeController::class, 'jwstFeed']);
Route::get("/api/astro/events", [\App\Http\Controllers\Api\AstronomyEventsController::class, "fetchEvents"]);
Route::get("/api/astro/auth", [\App\Http\Controllers\Api\AstronomyEventsController::class, "getAuthString"]);

// CMS
Route::get('/page/{slug}', [\App\Http\Controllers\Web\ContentController::class, 'showPage']);
