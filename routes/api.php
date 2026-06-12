<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AiArtworkController;
use App\Http\Controllers\Api\DesignController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Middleware\EnsureAdminToken;
use Illuminate\Support\Facades\Route;

Route::post('/designs', [DesignController::class, 'store']);
Route::get('/designs/{publicId}', [DesignController::class, 'show']);

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{reference}', [OrderController::class, 'show']);

Route::post('/ai/artwork', [AiArtworkController::class, 'generate'])
    ->middleware('throttle:10,1');

Route::middleware(EnsureAdminToken::class)->prefix('admin')->group(function () {
    Route::get('/orders', [AdminController::class, 'orders']);
    Route::patch('/orders/{reference}/status', [AdminController::class, 'updateOrderStatus']);
});
