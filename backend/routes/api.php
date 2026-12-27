<?php

use App\Http\Controllers\Api\MiniAppController;
use Illuminate\Support\Facades\Route;

Route::prefix('miniapp')
    ->middleware('tg.initdata')
    ->group(function () {
        Route::get('me', [MiniAppController::class, 'me']);
        Route::post('reading', [MiniAppController::class, 'reading']);
        Route::get('card-of-day', [MiniAppController::class, 'cardOfDay']);
        Route::get('history', [MiniAppController::class, 'history']);
        Route::post('explanations/purchase', [MiniAppController::class, 'purchase']);
        Route::post('explanation', [MiniAppController::class, 'explanation']);
    });
