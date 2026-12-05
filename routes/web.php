<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\CalculationHistoryController;
use App\Http\Controllers\CalculatorAssistantController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmChatController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\FieldJournalController;
use App\Http\Controllers\FieldLocationController;
use App\Http\Controllers\FieldTaskController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketChatController;
use App\Http\Controllers\MarketMonitoringController;
use App\Http\Controllers\MarketPriceController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReviewController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewSummaryController;
use App\Http\Controllers\SellingPriceCalculatorController;
use App\Http\Controllers\TeamMemberController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/tanya-ai', [FarmChatController::class, 'show'])->name('farm-chat.show');
Route::post('/tanya-ai', [FarmChatController::class, 'ask'])->middleware('throttle:ai-assist')->name('farm-chat.ask');
Route::get('/berita', [NewsController::class, 'index'])->name('news.index');
Route::get('/berita/{article}', [NewsController::class, 'show'])->whereNumber('article')->name('news.show');
Route::post('/berita/{article}/analisis', [NewsController::class, 'analyze'])->whereNumber('article')->middleware('throttle:ai-assist')->name('news.analyze');
Route::get('/tim/{slot}/foto', [TeamMemberController::class, 'photo'])->where('slot', '[1-4]')->name('team.photo');
Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1,google-auth:')->name('google.redirect');
    Route::get('/auth/google/complete', [GoogleAuthController::class, 'complete'])->name('google.complete');
    Route::post('/auth/google/complete', [GoogleAuthController::class, 'store'])->middleware('throttle:6,1,google-signup:')->name('google.store');
});
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:10,1,google-auth:')->name('google.callback');
Route::get('/auth/google/link', [GoogleAuthController::class, 'link'])->middleware(['auth', 'password.confirm', 'throttle:6,1,google-link:'])->name('google.link');
Route::get('/harga', MarketPriceController::class)->name('prices.index');
Route::get('/pantauan-harga', [MarketMonitoringController::class, 'index'])->name('market.monitor');
Route::get('/bandingkan-harga', [MarketMonitoringController::class, 'compare'])->name('market.compare');
Route::get('/pantauan-harga/ekspor', [MarketMonitoringController::class, 'export'])->name('market.export');
Route::post('/pantauan-harga/favorit', [MarketMonitoringController::class, 'favorite'])->middleware('auth')->name('market.favorite');
Route::middleware('can:use-selling-price-calculator')->group(function () {
    Route::get('/kalkulator', [SellingPriceCalculatorController::class, 'show'])->name('calculator.show');
    Route::post('/kalkulator', [SellingPriceCalculatorController::class, 'calculate'])->name('calculator.calculate');
    Route::post('/api/ai/calculator', CalculatorAssistantController::class)->middleware('throttle:ai-assist')->name('calculator.assistant');
    Route::middleware('auth')->group(function () {
        Route::get('/kalkulator/riwayat', [CalculationHistoryController::class, 'index'])->name('calculator.history');
        Route::post('/kalkulator/riwayat', [CalculationHistoryController::class, 'store'])->name('calculator.save');
        Route::delete('/kalkulator/riwayat/{calculation}', [CalculationHistoryController::class, 'destroy'])->whereNumber('calculation')->name('calculator.delete');
        Route::get('/kalkulator/riwayat/{calculation}/ekspor', [CalculationHistoryController::class, 'export'])->whereNumber('calculation')->name('calculator.export');
    });
});
Route::get('/hasil-panen', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/hasil-panen/{product}', [CatalogController::class, 'show'])->whereNumber('product')->name('catalog.show');
Route::get('/hasil-panen/{product}/foto', [CatalogController::class, 'photo'])->whereNumber('product')->name('catalog.photo');

Route::get('/tanya-harga-pasar', fn () => redirect(route('home').'#tanya-harga-pasar'))->name('ai.market-chat.open');
Route::post('/api/ai/market-chat', MarketChatController::class)->middleware('throttle:ai-assist')->name('ai.market-chat');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/api/ai/assist', AiAssistantController::class)->middleware('throttle:ai-assist')->name('ai.assist');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('admin/dashboard', [DashboardController::class, 'admin'])->middleware('role:admin')->name('admin.dashboard');
    Route::post('admin/berita/sinkron', [NewsController::class, 'sync'])->middleware(['role:admin', 'throttle:2,1'])->name('admin.news.sync');
    Route::prefix('admin/tim')->name('admin.team.')->middleware('role:admin')->group(function () {
        Route::get('/', [TeamMemberController::class, 'index'])->name('index');
        Route::put('{slot}', [TeamMemberController::class, 'update'])->where('slot', '[1-4]')->name('update');
        Route::delete('{slot}', [TeamMemberController::class, 'destroy'])->where('slot', '[1-4]')->name('destroy');
    });
    Route::get('petani/dashboard', [DashboardController::class, 'petani'])->middleware('role:petani')->name('petani.dashboard');
    Route::get('petani/dashboard/ekspor', [DashboardController::class, 'salesExport'])
        ->middleware('role:petani')->name('petani.sales.export');
    Route::post('petani/dashboard/analisis-ai', [DashboardController::class, 'salesAssistant'])
        ->middleware(['role:petani', 'throttle:ai-assist'])->name('petani.sales.assistant');
    Route::get('pembeli/dashboard', [DashboardController::class, 'pembeli'])->middleware('role:pembeli')->name('pembeli.dashboard');

    Route::middleware('role:pembeli')->group(function () {
        Route::get('hasil-panen/{product}/pesan', [OrderController::class, 'create'])->whereNumber('product')->name('orders.create');
        Route::post('hasil-panen/{product}/pesan', [OrderController::class, 'store'])->whereNumber('product')->name('orders.store');
        Route::post('pesanan/{order}/ulasan', OrderReviewController::class)->whereNumber('order')->name('orders.review');
    });

    Route::prefix('pesanan')->name('orders.')->middleware('role:petani,pembeli')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('{order}', [OrderController::class, 'show'])->whereNumber('order')->name('show');
        Route::patch('{order}/{status}', [OrderController::class, 'update'])->whereNumber('order')->name('update');
    });

    Route::prefix('petani/produk')->name('petani.products.')->middleware('role:petani')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('tambah', [ProductController::class, 'create'])->name('create');
        Route::post('deskripsi-ai', [ProductController::class, 'generateDescription'])
            ->middleware('throttle:ai-assist')
            ->name('ai-description');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::get('{product}/performa', [ProductController::class, 'performance'])->whereNumber('product')->name('performance');
        Route::post('{product}/performa/ulasan-ai', ProductReviewSummaryController::class)
            ->whereNumber('product')->middleware('throttle:ai-assist')->name('reviews.summary');
        Route::get('{product}/performa/ekspor', [DashboardController::class, 'salesExport'])->whereNumber('product')->name('performance.export');
        Route::post('{product}/performa/analisis-ai', [DashboardController::class, 'salesAssistant'])
            ->whereNumber('product')->middleware('throttle:ai-assist')->name('performance.assistant');
        Route::patch('{product}', [ProductController::class, 'update'])->name('update');
        Route::patch('{product}/status', [ProductController::class, 'updateStatus'])->name('status');
        Route::get('{product}/foto', [ProductController::class, 'photo'])->name('photo');
    });

    Route::prefix('petani/lahan')->name('petani.fields.')->middleware('role:petani')->group(function () {
        Route::get('/', [FieldController::class, 'index'])->name('index');
        Route::get('tambah', [FieldController::class, 'create'])->name('create');
        Route::get('cari-lokasi', FieldLocationController::class)->middleware('throttle:10,1')->name('location.search');
        Route::post('/', [FieldController::class, 'store'])->name('store');
        Route::get('{field}', [FieldController::class, 'show'])->whereNumber('field')->name('show');
        Route::get('{field}/edit', [FieldController::class, 'edit'])->whereNumber('field')->name('edit');
        Route::patch('{field}', [FieldController::class, 'update'])->whereNumber('field')->name('update');
        Route::delete('{field}', [FieldController::class, 'destroy'])->whereNumber('field')->name('destroy');
        Route::get('{field}/jurnal', [FieldJournalController::class, 'index'])->whereNumber('field')->name('journal');
        Route::post('{field}/jurnal', [FieldJournalController::class, 'store'])->whereNumber('field')->name('journal.store');
        Route::get('{field}/jurnal/{entry}/foto', [FieldJournalController::class, 'photo'])->whereNumber(['field', 'entry'])->name('journal.photo');
        Route::delete('{field}/jurnal/{entry}', [FieldJournalController::class, 'destroy'])->whereNumber(['field', 'entry'])->name('journal.delete');
        Route::get('{field}/tindakan', [FieldTaskController::class, 'index'])->whereNumber('field')->name('tasks');
        Route::post('{field}/tindakan', [FieldTaskController::class, 'store'])->whereNumber('field')->name('tasks.store');
        Route::post('{field}/tindakan-ai', [FieldTaskController::class, 'adopt'])->whereNumber('field')->name('tasks.adopt');
        Route::patch('{field}/tindakan/{task}', [FieldTaskController::class, 'update'])->whereNumber(['field', 'task'])->name('tasks.update');
        Route::delete('{field}/tindakan/{task}', [FieldTaskController::class, 'destroy'])->whereNumber(['field', 'task'])->name('tasks.delete');
        Route::post('{field}/cuaca', [FieldController::class, 'syncWeather'])->whereNumber('field')->name('weather.sync');
        Route::post('{field}/observasi/sync', [FieldController::class, 'syncSatellite'])->whereNumber('field')->name('observations.sync');
        Route::post('{field}/observasi', [FieldController::class, 'storeObservation'])->whereNumber('field')->name('observations.store');
        Route::post('{field}/rekomendasi', [FieldController::class, 'generateRecommendation'])
            ->whereNumber('field')->middleware('throttle:ai-assist')->name('recommendations.generate');
    });
});

require __DIR__.'/settings.php';
