<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    DashboardController,
    OsdrController,
    IssController,
    ProxyController,
    CmsController,
    AstroController,
    LegacyController
};

Route::get('/', fn() => redirect('/dashboard'));

// Отдельные контексты
Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/iss',       [IssController::class,      'index']);
Route::get('/osdr',      [OsdrController::class,     'index']);
Route::get('/legacy',    [LegacyController::class,   'index']);

// API/прокси
Route::get('/api/iss/last',  [ProxyController::class, 'last']);
Route::get('/api/iss/trend', [ProxyController::class, 'trend']);
Route::get('/api/jwst/feed', [DashboardController::class, 'jwstFeed']);
Route::get('/api/astro/events', [AstroController::class, 'events']);
Route::get('/api/legacy', [LegacyController::class, 'api']);

// CMS
Route::get('/page/{slug}', [CmsController::class, 'page']);
