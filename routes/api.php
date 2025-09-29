<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\VerifyAccessKey;
use App\Http\Middleware\VerifyAccessAndJwt;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WebhookController;

Route::post('/payment/webhook', [WebhookController::class, 'handle']);

Route::middleware([VerifyAccessKey::class])->group(function() {
    Route::post('/users/register', [AuthController::class,'register']);
    Route::post('/users/login', [AuthController::class,'login']);
});

Route::middleware([VerifyAccessAndJwt::class])->group(function() {
    Route::get('/me', [AuthController::class,'me']);
    Route::post('/users/logout', [AuthController::class,'logout']);
    Route::post('/checkout', [CheckoutController::class,'checkout']);
    Route::get('/orders/history', [CheckoutController::class, 'history']);
    Route::post('/payments/create', [PaymentController::class,'createPayment']);
    Route::get('/payment/status/{order_id}', [PaymentController::class, 'status']);
    Route::get('/orders', [OrderController::class,'index']);
    Route::get('/products', [ProductController::class,'getProducts']);
    Route::get('/product/{id}', [ProductController::class,'getProduct']);
});
