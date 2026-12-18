<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MarketReferenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// ---------------------------------------------------------------- Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1')->name('login.attempt');
    Route::get('/captcha', [LoginController::class, 'captcha'])->middleware('throttle:60,1')->name('captcha');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ---------------------------------------------------------------- Aplikasi
Route::middleware('auth')->group(function () {
    // Halaman sementara: diganti di tahap masing-masing.
    $soon = fn (string $title, string $stage) => fn () => view('pages.placeholder', ['title' => $title, 'stage' => $stage]);

    Route::get('/dashboard', $soon('Dashboard', 'Tahap 7'))->middleware('menu:dashboard')->name('dashboard');
        Route::middleware('menu:profile')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });

        Route::prefix('data-market')->name('data-market.')->middleware('menu:data-market')->group(function () {
        Route::get('/', [MarketReferenceController::class, 'index'])->name('index');
        Route::post('/', [MarketReferenceController::class, 'store'])->name('store');
        Route::post('/bulk-delete', [MarketReferenceController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::put('/{reference}', [MarketReferenceController::class, 'update'])->name('update');
        Route::delete('/{reference}', [MarketReferenceController::class, 'destroy'])->name('destroy');
    });
    Route::get('/data-wilayah', $soon('Data Wilayah', 'Tahap 5'))->middleware('menu:data-wilayah')->name('data-wilayah.index');
    Route::get('/mapping-location', $soon('Mapping Location Event', 'Tahap 6'))->middleware('menu:mapping-location')->name('mapping-location.index');
        Route::prefix('master-role')->name('master-role.')->middleware('menu:master-role')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('status');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::get('/log-activity', [ActivityLogController::class, 'index'])->middleware('menu:log-activity')->name('log-activity.index');
});