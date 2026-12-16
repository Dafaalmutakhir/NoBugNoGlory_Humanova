<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WarCutiAdminController;
use App\Http\Controllers\WarCutiController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/war-cuti');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'createRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'storeRegistration'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/war-cuti', [WarCutiAdminController::class, 'index'])->name('dashboard');
        Route::get('/war-cuti/periods/create', [WarCutiAdminController::class, 'create'])->name('periods.create');
        Route::post('/war-cuti/periods', [WarCutiAdminController::class, 'store'])->name('periods.store');
        Route::get('/war-cuti/periods/{period}/edit', [WarCutiAdminController::class, 'edit'])->name('periods.edit');
        Route::put('/war-cuti/periods/{period}', [WarCutiAdminController::class, 'update'])->name('periods.update');
    });

    Route::middleware('role:participant,karyawan')->group(function (): void {
        Route::get('/war-cuti', [WarCutiController::class, 'index'])->name('war-cuti.index');
        Route::get('/war-cuti/metode', [WarCutiController::class, 'createMethod'])->name('war-cuti.method.create');
        Route::post('/war-cuti/metode', [WarCutiController::class, 'selectMethod'])->name('war-cuti.method.store');
        Route::get('/war-cuti/perbandingan', [WarCutiController::class, 'compare'])->name('war-cuti.comparison');
        Route::post('/war-cuti/claim', [WarCutiController::class, 'store'])->name('war-cuti.store');
    });
});
