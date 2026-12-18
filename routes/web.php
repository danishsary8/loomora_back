<?php

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\ApiDocsController;
use Illuminate\Support\Facades\Route;

// The API itself lives in routes/api.php. The only web pages are the live API reference.
// The bare address answers like the health check, so an uptime monitor pointed at it sees the API up.
Route::get('/', HealthController::class)->name('home');
Route::get('/docs', [ApiDocsController::class, 'page'])->name('docs');
Route::get('/docs/openapi.yaml', [ApiDocsController::class, 'spec'])->name('docs.spec');
