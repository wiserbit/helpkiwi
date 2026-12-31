<?php

use App\Http\Controllers\Api\DemoApiController;
use App\Http\Controllers\Api\WidgetApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('widget/{siteKey}')->group(function () {
    Route::get('/config', [WidgetApiController::class, 'config'])
        ->name('api.widget.config');

    Route::post('/chat', [WidgetApiController::class, 'chat'])
        ->middleware('throttle:widget-chat')
        ->name('api.widget.chat');

    Route::post('/handoff', [WidgetApiController::class, 'handoff'])
        ->middleware('throttle:widget-handoff')
        ->name('api.widget.handoff');

    Route::post('/handoff-click', [WidgetApiController::class, 'handoffClick'])
        ->middleware('throttle:widget-rate')
        ->name('api.widget.handoff-click');

    Route::post('/messages/{message}/rate', [WidgetApiController::class, 'rateMessage'])
        ->middleware('throttle:widget-rate')
        ->name('api.widget.messages.rate');

    Route::post('/conversations/{conversation}/rate', [WidgetApiController::class, 'rateConversation'])
        ->middleware('throttle:widget-rate')
        ->name('api.widget.conversations.rate');
});

Route::prefix('demo')->group(function () {
    Route::post('/crawl', [DemoApiController::class, 'crawl'])
        ->middleware('throttle:demo-crawl')
        ->name('api.demo.crawl');

    Route::post('/chat', [DemoApiController::class, 'chat'])
        ->middleware('throttle:demo-chat')
        ->name('api.demo.chat');
});
