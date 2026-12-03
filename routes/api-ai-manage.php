<?php

use App\Http\Controllers\Api\AiManage\AiManageDataController;
use App\Http\Controllers\Api\AiManage\AiManagePromptController;

/*
|--------------------------------------------------------------------------
| AI For Game Management API (T-019)
|--------------------------------------------------------------------------
|
| Header: X-Api-Key: {admin_api_token}
| Prefix: /api/manage/ai
| Docs:   docs/ai/MANAGE-API.md, docs/openapi.yaml (tag "AI Manage")
|
*/
Route::prefix('manage/ai')->name('api.manage.ai.')->middleware(['api.key', 'throttle:60,1'])->group(function () {
    $write = 'throttle:20,1';
    $id = '[0-9]+';
    $session = '[A-Za-z0-9-]{1,36}';

    // Prompt categories
    Route::get('/prompt-categories', [AiManagePromptController::class, 'categoryIndex'])->name('categories.index');
    Route::post('/prompt-categories', [AiManagePromptController::class, 'categoryStore'])->name('categories.store')->middleware($write);
    Route::put('/prompt-categories/{id}', [AiManagePromptController::class, 'categoryUpdate'])->name('categories.update')->where('id', $id)->middleware($write);
    Route::delete('/prompt-categories/{id}', [AiManagePromptController::class, 'categoryDestroy'])->name('categories.destroy')->where('id', $id)->middleware($write);

    // Prompts (static paths before /{id})
    Route::get('/prompts', [AiManagePromptController::class, 'promptIndex'])->name('prompts.index');
    Route::get('/prompts/export', [AiManagePromptController::class, 'export'])->name('prompts.export');
    Route::post('/prompts/import', [AiManagePromptController::class, 'import'])->name('prompts.import')->middleware($write);
    Route::post('/prompts/reorder', [AiManagePromptController::class, 'promptReorder'])->name('prompts.reorder')->middleware($write);
    Route::post('/prompts', [AiManagePromptController::class, 'promptStore'])->name('prompts.store')->middleware($write);
    Route::get('/prompts/{id}', [AiManagePromptController::class, 'promptShow'])->name('prompts.show')->where('id', $id);
    Route::put('/prompts/{id}', [AiManagePromptController::class, 'promptUpdate'])->name('prompts.update')->where('id', $id)->middleware($write);
    Route::post('/prompts/{id}/status', [AiManagePromptController::class, 'promptStatus'])->name('prompts.status')->where('id', $id)->middleware($write);
    Route::delete('/prompts/{id}', [AiManagePromptController::class, 'promptDestroy'])->name('prompts.destroy')->where('id', $id)->middleware($write);
    Route::post('/prompts/{id}/restore', [AiManagePromptController::class, 'promptRestore'])->name('prompts.restore')->where('id', $id)->middleware($write);

    // Engines
    Route::get('/engines', [AiManagePromptController::class, 'engineIndex'])->name('engines.index');
    Route::post('/engines', [AiManagePromptController::class, 'engineStore'])->name('engines.store')->middleware($write);
    Route::put('/engines/{id}', [AiManagePromptController::class, 'engineUpdate'])->name('engines.update')->where('id', $id)->middleware($write);
    Route::delete('/engines/{id}', [AiManagePromptController::class, 'engineDestroy'])->name('engines.destroy')->where('id', $id)->middleware($write);

    // Customer data
    Route::get('/customers/{id}/assets', [AiManageDataController::class, 'customerAssets'])->name('customers.assets')->where('id', $id);
    Route::get('/sessions', [AiManageDataController::class, 'sessionIndex'])->name('sessions.index');
    Route::get('/sessions/{sessionId}', [AiManageDataController::class, 'sessionShow'])->name('sessions.show')->where('sessionId', $session);
    Route::delete('/sessions/{sessionId}', [AiManageDataController::class, 'sessionDestroy'])->name('sessions.destroy')->where('sessionId', $session)->middleware($write);
    Route::get('/results', [AiManageDataController::class, 'resultIndex'])->name('results.index');
    Route::post('/results/{id}/hide', [AiManageDataController::class, 'resultHide'])->name('results.hide')->where('id', $id)->middleware($write);

    // Statistics
    Route::get('/stats', [AiManageDataController::class, 'stats'])->name('stats');
});
