<?php

use App\Http\Controllers\Api\Mobile\WeighingController as MobileWeighingController;
use App\Http\Controllers\Api\Partner\CreditController;
use App\Http\Controllers\Api\Partner\ProductController;
use App\Http\Controllers\Api\Partner\RedemptionController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\Totem\WeighingController as TotemWeighingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['status' => 'ok']));

Route::post('/register', RegisterController::class)->middleware('throttle:register');

Route::middleware(['static.token:totem', 'throttle:api'])->group(function () {
    Route::get('/check-queue', [TotemWeighingController::class, 'queue']);
    Route::get('/check-finish-weight/{user}', [TotemWeighingController::class, 'status']);
    Route::post('/confirmation-weighing/{user}', [TotemWeighingController::class, 'confirm']);
    Route::post('/send-results/{user}', [TotemWeighingController::class, 'results']);
    Route::post('/finish-interaction/{user}', [TotemWeighingController::class, 'finishInteraction']);
    Route::post('/finish-all/{user}', [TotemWeighingController::class, 'timeout']);
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/start-weighing/{user}', [MobileWeighingController::class, 'start']);
    Route::post('/finish-weighing/{user}', [MobileWeighingController::class, 'finish']);
    Route::get('/check-results/{user}', [MobileWeighingController::class, 'results']);
});

Route::middleware(['static.token:partner', 'throttle:api'])->group(function () {
    Route::get('/check-credits', CreditController::class);
    Route::post('/redeem', RedemptionController::class);
    Route::get('/get-all-products', [ProductController::class, 'index']);
});
