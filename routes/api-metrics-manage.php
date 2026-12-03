<?php

use App\Http\Controllers\Api\MetricsManageController;

/*
| Business metrics API (T-005). Header: X-Api-Key. Prefix: /api/manage/metrics. Docs: docs/ai/MANAGE-API.md
*/
Route::prefix('manage/metrics')->name('api.manage.metrics.')->middleware(['api.key', 'throttle:30,1'])->group(function () {
    Route::get('/weekly', [MetricsManageController::class, 'weekly'])->name('weekly');
});
