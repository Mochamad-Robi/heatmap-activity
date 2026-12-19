<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardMapController;
use App\Http\Controllers\MappingLocationController;
use App\Http\Controllers\MarketReferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Wilayah\AreaCategoryController;
use App\Http\Controllers\Wilayah\DealerController;
use App\Http\Controllers\Wilayah\HeatmapController;
use App\Http\Controllers\Wilayah\KabupatenController;
use App\Http\Controllers\Wilayah\KecamatanController;
use App\Http\Controllers\Wilayah\KecamatanImportController;
use Illuminate\Support\Facades\Route;

/*
| Batas laju (throttle:jumlah,menit) per pengguna/IP:
| - login 20/menit (ditambah 5 percobaan gagal/menit per akun+IP di controller) dan captcha 60/menit
| - impor & hitung ulang 10/menit, ekspor/template 30/menit, data peta & ubah warna/kategori 60/menit
*/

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

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('menu:dashboard')->name('dashboard');
    Route::get('/dashboard/map-data', [DashboardMapController::class, 'data'])->middleware(['menu:dashboard', 'throttle:60,1'])->name('dashboard.map');
    Route::post('/dashboard/region-color/{region}', [DashboardMapController::class, 'color'])->middleware(['menu:data-wilayah', 'throttle:60,1'])->name('dashboard.region-color');
    Route::post('/dashboard/region-category/{region}', [DashboardMapController::class, 'category'])->middleware(['menu:data-wilayah', 'throttle:30,1'])->name('dashboard.region-category');

    // Profile
    Route::middleware('menu:profile')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('profile.password');
    });

    // Menu 1. Data Market
    Route::prefix('data-market')->name('data-market.')->middleware('menu:data-market')->group(function () {
        Route::get('/', [MarketReferenceController::class, 'index'])->name('index');
        Route::post('/', [MarketReferenceController::class, 'store'])->name('store');
        Route::post('/bulk-delete', [MarketReferenceController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::put('/{reference}', [MarketReferenceController::class, 'update'])->name('update');
        Route::delete('/{reference}', [MarketReferenceController::class, 'destroy'])->name('destroy');
    });

    // Menu 2. Data Wilayah
    Route::prefix('data-wilayah')->name('data-wilayah.')->middleware('menu:data-wilayah')->group(function () {
        Route::get('/', fn () => redirect()->route('data-wilayah.kabupaten.index'))->name('index');

        // Tab Kabupaten
        Route::get('/kabupaten', [KabupatenController::class, 'index'])->name('kabupaten.index');
        Route::post('/kabupaten', [KabupatenController::class, 'store'])->name('kabupaten.store');
        Route::post('/kabupaten/bulk-delete', [KabupatenController::class, 'bulkDestroy'])->name('kabupaten.bulk-destroy');
        Route::put('/kabupaten/{kabupaten}', [KabupatenController::class, 'update'])->name('kabupaten.update');
        Route::delete('/kabupaten/{kabupaten}', [KabupatenController::class, 'destroy'])->name('kabupaten.destroy');

        // Tab Kecamatan
        Route::get('/kecamatan', [KecamatanController::class, 'index'])->name('kecamatan.index');
        Route::get('/kecamatan/template', [KecamatanImportController::class, 'template'])->middleware('throttle:30,1')->name('kecamatan.template');
        Route::post('/kecamatan/import', [KecamatanImportController::class, 'import'])->middleware('throttle:10,1')->name('kecamatan.import');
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
        Route::post('/heatmap', [HeatmapController::class, 'store'])->middleware('throttle:10,1')->name('heatmap.store');
        Route::delete('/heatmap/{period}', [HeatmapController::class, 'destroy'])->name('heatmap.destroy');
    });

    // Menu 3. Mapping Location Event
    Route::prefix('mapping-location')->name('mapping-location.')->middleware('menu:mapping-location')->group(function () {
        Route::get('/', [MappingLocationController::class, 'index'])->name('index');
        Route::get('/export', [MappingLocationController::class, 'export'])->middleware('throttle:30,1')->name('export');
        Route::get('/template', [MappingLocationController::class, 'template'])->middleware('throttle:30,1')->name('template');
        Route::post('/', [MappingLocationController::class, 'store'])->name('store');
        Route::post('/import', [MappingLocationController::class, 'import'])->middleware('throttle:10,1')->name('import');
        Route::post('/relocate', [MappingLocationController::class, 'relocate'])->middleware('throttle:10,1')->name('relocate');
        Route::post('/bulk-destroy', [MappingLocationController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::put('/{event}', [MappingLocationController::class, 'update'])->name('update');
        Route::delete('/{event}', [MappingLocationController::class, 'destroy'])->name('destroy');
    });

    // Menu 4. Master Role
    Route::prefix('master-role')->name('master-role.')->middleware('menu:master-role')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->middleware('throttle:20,1')->name('update');
        Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('status');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    // Menu 5. Laporan (BRD bab 6)
    Route::middleware('menu:laporan')->group(function () {
        Route::get('/laporan/{report}/export', [ReportController::class, 'export'])->middleware('throttle:30,1')->name('laporan.export');
        Route::get('/laporan/{report?}', [ReportController::class, 'show'])->name('laporan.show');
    });

    // Log Activity (Super Admin)
    Route::get('/log-activity', [ActivityLogController::class, 'index'])->middleware('menu:log-activity')->name('log-activity.index');
});