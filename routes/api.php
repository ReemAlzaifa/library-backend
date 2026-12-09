<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:verify-email');
    Route::post('/resend-code', [AuthController::class, 'resendCode'])->middleware('throttle:resend-code');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/device-token', [AuthController::class, 'deviceToken']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('role:owner');
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);
    Route::post('/books', [BookController::class, 'store'])->middleware('role:owner');
    Route::put('/books/{book}', [BookController::class, 'update'])->middleware('role:owner');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->middleware('role:owner');
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware(['role:borrower', 'throttle:orders']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('role:owner');
    Route::patch('/orders/{order}/payment', [OrderController::class, 'updatePayment'])->middleware('role:owner');
    Route::get('/payment-info', [PaymentController::class, 'info']);
    Route::post('/orders/{order}/payment-proof', [PaymentController::class, 'uploadProof'])->middleware(['role:borrower', 'throttle:10,1']);
    Route::get('/orders/{order}/payment-proof', [PaymentController::class, 'showProof']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/favorites', [FavoriteController::class, 'index'])->middleware('role:borrower');
    Route::post('/favorites/{book}', [FavoriteController::class, 'store'])->middleware('role:borrower');
    Route::delete('/favorites/{book}', [FavoriteController::class, 'destroy'])->middleware('role:borrower');
    Route::get('/reports/summary', [ReportController::class, 'summary'])->middleware('role:owner');
    Route::get('/reports/top-books', [ReportController::class, 'topBooks'])->middleware('role:owner');
});