
<?php

use App\Http\Controllers\Api\ErdApiController;
use App\Http\Controllers\Api\FrontofficeAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/passgo/ping', [ErdApiController::class, 'ping']);

Route::get('/passgo/records/{module}', [ErdApiController::class, 'records']);

Route::get('/passgo/trips', [ErdApiController::class, 'trips'])
    ->middleware(['web', 'throttle:30,1']);

Route::post('/passgo/trips', [ErdApiController::class, 'createTrip'])
    ->middleware(['web', 'throttle:5,1']);

Route::post('/passgo/orders', [ErdApiController::class, 'createOrder'])
    ->middleware(['web', 'throttle:10,1']);

Route::middleware('web')->prefix('/passgo/auth')->group(function () {
    Route::get('/session', [FrontofficeAuthController::class, 'session']);
    Route::post('/register', [FrontofficeAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [FrontofficeAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [FrontofficeAuthController::class, 'logout']);
});

Route::post('/passgo/orders/{code}/payment-notice', [ErdApiController::class, 'paymentNotice'])
    ->where('code', '[A-Za-z0-9-]+')
    ->middleware('throttle:5,1');

Route::get('/passgo/orders/{code}/status', [ErdApiController::class, 'orderStatus'])
    ->where('code', '[A-Za-z0-9-]+')
    ->middleware('throttle:30,1');
