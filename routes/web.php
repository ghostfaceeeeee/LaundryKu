<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Admin + kasir
    Route::resource('customers', CustomerController::class)->except('show');
    Route::resource('packages', PackageController::class)->only('index');
    Route::resource('transactions', TransactionController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('transactions/{transaction}/status', [TransactionController::class, 'advanceStatus'])->name('transactions.status');
    Route::patch('transactions/{transaction}/payment', [TransactionController::class, 'pay'])->name('transactions.payment');
    Route::patch('transactions/{transaction}/delivery', [TransactionController::class, 'updateDelivery'])->name('transactions.delivery');
    Route::get('transactions/{transaction}/proof', [TransactionController::class, 'proof'])->name('transactions.proof');

    // Khusus admin
    Route::middleware('can:admin')->group(function () {
        Route::resource('packages', PackageController::class)->except(['index', 'show']);
        Route::delete('transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
        Route::resource('users', UserController::class)->except('show');
    });
});
