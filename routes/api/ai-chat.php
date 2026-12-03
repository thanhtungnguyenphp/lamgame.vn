<?php

use App\Http\Controllers\Api\AiChatController;

Route::prefix('v1/ai-chat')->name('api.ai-chat.')->group(function () {
    Route::middleware(['auth:sanctum-customer', 'throttle:ai'])->group(function () {
        Route::post('/message', [AiChatController::class, 'message'])->name('message');
        Route::post('/stream', [AiChatController::class, 'stream'])->name('stream');
        Route::get('/sessions', [AiChatController::class, 'sessions'])->name('sessions');
        // T-017: conversation history and attachable assets for the AI For Game workspace.
        Route::get('/sessions/{sessionId}', [AiChatController::class, 'sessionShow'])->name('sessions.show')->where('sessionId', '[A-Za-z0-9-]{1,36}');
        Route::delete('/sessions/{sessionId}', [AiChatController::class, 'sessionDestroy'])->name('sessions.destroy')->where('sessionId', '[A-Za-z0-9-]{1,36}');
        Route::get('/assets', [AiChatController::class, 'assets'])->name('assets');
        // T-018: prompt library and engine list.
        Route::get('/prompts', [AiChatController::class, 'prompts'])->name('prompts');
        Route::get('/engines', [AiChatController::class, 'engines'])->name('engines');
        Route::get('/config', [AiChatController::class, 'config'])->name('config');
    });
});
