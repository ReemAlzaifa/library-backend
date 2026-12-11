<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\WebBookController;
use App\Http\Controllers\WebCategoryController;
use App\Http\Controllers\WebLocaleController;
use App\Http\Controllers\WebOrderController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/locale/{locale}', [WebLocaleController::class, 'switch'])->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:owner'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', fn () => to_route('dashboard.books.index'))->name('home');
    Route::get('/report', [DashboardController::class, 'report'])->name('report');

    Route::get('/books', [WebBookController::class, 'index'])->name('books.index');
    Route::get('/books/create', [WebBookController::class, 'create'])->name('books.create');
    Route::post('/books', [WebBookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}/edit', [WebBookController::class, 'edit'])->name('books.edit');
    Route::put('/books/{book}', [WebBookController::class, 'update'])->name('books.update');
    Route::delete('/books/{book}', [WebBookController::class, 'destroy'])->name('books.destroy');

    Route::post('/categories', [WebCategoryController::class, 'store'])->name('categories.store');

    Route::get('/orders', [WebOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [WebOrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [WebOrderController::class, 'status'])->name('orders.status');
    Route::patch('/orders/{order}/payment', [WebOrderController::class, 'payment'])->name('orders.payment');
    Route::get('/orders/{order}/payment-proof', [WebOrderController::class, 'proof'])->name('orders.proof');
});
