<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MarketReferenceController;
use App\Http\Controllers\Wilayah\KabupatenController;
use App\Http\Controllers\Wilayah\KecamatanController;
use App\Http\Controllers\Wilayah\KecamatanImportController;
use App\Http\Controllers\Wilayah\DealerController;
use App\Http\Controllers\Wilayah\AreaCategoryController;
use App\Http\Controllers\Wilayah\HeatmapController;
use App\Http\Controllers\MappingLocationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardMapController;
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

        Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('menu:dashboard')->name('dashboard');
        Route::get('/dashboard/map-data', [DashboardMapController::class, 'data'])->middleware('menu:dashboard')->name('dashboard.map');
        Route::post('/dashboard/region-color/{region}', [DashboardMapController::class, 'color'])->middleware('menu:data-wilayah')->name('dashboard.region-color');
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
        Route::prefix('data-wilayah')->name('data-wilayah.')->middleware('menu:data-wilayah')->group(function () use ($soon) {
        Route::get('/', fn () => redirect()->route('data-wilayah.kabupaten.index'))->name('index');

        // Tab Kabupaten
        Route::get('/kabupaten', [KabupatenController::class, 'index'])->name('kabupaten.index');
        Route::post('/kabupaten', [KabupatenController::class, 'store'])->name('kabupaten.store');
        Route::post('/kabupaten/bulk-delete', [KabupatenController::class, 'bulkDestroy'])->name('kabupaten.bulk-destroy');
        Route::put('/kabupaten/{kabupaten}', [KabupatenController::class, 'update'])->name('kabupaten.update');
        Route::delete('/kabupaten/{kabupaten}', [KabupatenController::class, 'destroy'])->name('kabupaten.destroy');

        // Tab Kecamatan
        Route::get('/kecamatan', [KecamatanController::class, 'index'])->name('kecamatan.index');
        Route::get('/kecamatan/template', [KecamatanImportController::class, 'template'])->name('kecamatan.template');
        Route::post('/kecamatan/import', [KecamatanImportController::class, 'import'])->name('kecamatan.import');
        Route::post('/kecamatan', [KecamatanController::class, 'store'])->name('kecamatan.store');
        Route::post('/kecamatan/bulk-delete', [KecamatanController::class, 'bulkDestroy'])->name('kecamatan.bulk-destroy');
        Route::put('/kecamatan/{kecamatan}', [KecamatanController::class, 'update'])->name('kecamatan.update');
        Route::delete('/kecamatan/{kecamatan}', [KecamatanController::class, 'destroy'])->name('kecamatan.destroy');
        // Tab Dealer
        Route::get('/dealer', [DealerController::class, 'index'])->name('dealer.index');
        Route::post('/dealer', [DealerController::class, 'store'])->name('dealer.store');
        Route::post('/dealer/bulk-delete', [DealerController::class, 'bulkDestroy'])->name('dealer.bulk-destroy');
        Route::put('/dealer/{dealer}', [DealerController::class, 'update'])->name('dealer.update');
        Route::delete('/dealer/{dealer}', [DealerController::class, 'destroy'])->name('dealer.destroy');
        // Tab Poligon (kategori area + warna)
        Route::get('/poligon', [AreaCategoryController::class, 'index'])->name('poligon.index');
        Route::post('/poligon', [AreaCategoryController::class, 'store'])->name('poligon.store');
        Route::put('/poligon/{category}', [AreaCategoryController::class, 'update'])->name('poligon.update');
        Route::delete('/poligon/{category}', [AreaCategoryController::class, 'destroy'])->name('poligon.destroy');
        // Tab Heatmap (impor KML per bulan)
        Route::get('/heatmap', [HeatmapController::class, 'index'])->name('heatmap.index');
        Route::post('/heatmap', [HeatmapController::class, 'store'])->name('heatmap.store');
        Route::delete('/heatmap/{period}', [HeatmapController::class, 'destroy'])->name('heatmap.destroy');
    });
        // Menu 3. Mapping Location Event
        Route::prefix('mapping-location')->name('mapping-location.')->middleware('menu:mapping-location')->group(function () {
        Route::get('/', [MappingLocationController::class, 'index'])->name('index');
        Route::get('/template', [MappingLocationController::class, 'template'])->name('template');
        Route::post('/import', [MappingLocationController::class, 'import'])->name('import');
        Route::post('/relocate', [MappingLocationController::class, 'relocate'])->name('relocate');
        Route::post('/bulk-destroy', [MappingLocationController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::delete('/{event}', [MappingLocationController::class, 'destroy'])->name('destroy');
        Route::get('/export', [MappingLocationController::class, 'export'])->name('export');
        Route::post('/', [MappingLocationController::class, 'store'])->name('store');
        Route::put('/{event}', [MappingLocationController::class, 'update'])->name('update');
    });
        Route::prefix('master-role')->name('master-role.')->middleware('menu:master-role')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('status');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    Route::get('/log-activity', [ActivityLogController::class, 'index'])->middleware('menu:log-activity')->name('log-activity.index');
});