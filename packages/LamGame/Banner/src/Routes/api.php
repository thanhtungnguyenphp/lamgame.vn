<?php

use Illuminate\Support\Facades\Route;
use LamGame\Banner\Http\Controllers\Api\BannerController;

/*
|--------------------------------------------------------------------------
| Banner API Routes
|--------------------------------------------------------------------------
|
| These routes are for the Banner API and are prefixed with 'api/banners'
| All routes use the 'api' middleware group with throttling.
|
*/

Route::middleware(['api', 'throttle:60,1'])->prefix('api/banners')->group(function () {
    
    // Get banners with filtering
    Route::get('/', [BannerController::class, 'index'])
        ->name('api.banners.index');
    
    // Get banners by specific position
    Route::get('/position/{position}', [BannerController::class, 'getByPosition'])
        ->name('api.banners.position')
        ->where('position', '[a-zA-Z0-9_-]+');
    
    // Track click
    Route::post('/{id}/track-click', [BannerController::class, 'trackClick'])
        ->name('api.banners.click')
        ->where('id', '[0-9]+');
    
    // Track impression
    Route::post('/{id}/track-impression', [BannerController::class, 'trackImpression'])
        ->name('api.banners.impression')
        ->where('id', '[0-9]+');
    
    // Get available positions
    Route::get('/positions', [BannerController::class, 'positions'])
        ->name('api.banners.positions');
    
    // Get available device types
    Route::get('/device-types', [BannerController::class, 'deviceTypes'])
        ->name('api.banners.device-types');
        
    // Delete banner
});

/*
|--------------------------------------------------------------------------
| Protected write route (X-Api-Key, same as /api/manage/banners)
|--------------------------------------------------------------------------
|
| DELETE used to be public (only throttled), so anyone could delete a banner
| and its image. It now requires the admin API key. The equivalent management
| endpoint is DELETE /api/manage/banners/{id} (api-management.php).
|
*/
Route::middleware(['api', 'api.key', 'throttle:60,1'])->prefix('api/banners')->group(function () {
    Route::delete('/{id}', [BannerController::class, 'destroy'])
        ->name('api.banners.destroy')
        ->where('id', '[0-9]+');
});
