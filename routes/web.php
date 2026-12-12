<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickOrderController;
use App\Http\Controllers\RestockRequestController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/katalog/{category:slug?}', [CatalogController::class, 'index'])->name('catalog');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
Route::post('/keranjang/voucher', [VoucherController::class, 'store'])->middleware('throttle:10,1')->name('voucher.store');
Route::delete('/keranjang/voucher', [VoucherController::class, 'destroy'])->name('voucher.destroy');
Route::patch('/keranjang/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
Route::delete('/keranjang/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::post('/midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');
Route::get('/pesanan', [OrderController::class, 'index'])->middleware('auth')->name('orders.index');
Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/ongkir/tujuan', [ShippingController::class, 'destinations'])->name('shipping.destinations');
    Route::get('/ongkir/tarif', [ShippingController::class, 'rates'])->name('shipping.rates');
});
Route::get('/halaman/{page}', fn (string $page) => view("pages.{$page}"))
    ->whereIn('page', ['cara-pemesanan', 'hubungi-kami', 'tentang-kami', 'syarat-ketentuan', 'panduan-ukuran'])->name('page');
Route::post('/kabari/{variant}', [RestockRequestController::class, 'store'])->middleware('throttle:5,1')->name('restock.store');

Route::middleware(['auth', 'can:reseller'])->group(function () {
    Route::get('/order-cepat', [QuickOrderController::class, 'create'])->name('quick-order.create');
    Route::post('/order-cepat', [QuickOrderController::class, 'store'])->middleware('throttle:10,1')->name('quick-order.store');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/favorit', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorit/{product:slug}', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorit/{product:slug}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Panel admin (design §4.1). Semua rute di sini wajib login + Gate admin.
Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('brand', Admin\BrandController::class)->except('show');
    Route::controller(Admin\StockController::class)->prefix('stok')->name('stock.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('riwayat', 'history')->name('history');
        Route::get('rekap', 'recap')->name('recap');
        Route::get('opname', 'createOpname')->name('opname');
        Route::post('opname', 'storeOpname');
        Route::get('{direction}', 'createMove')->whereIn('direction', ['masuk', 'keluar'])->name('move');
        Route::post('{direction}', 'storeMove')->whereIn('direction', ['masuk', 'keluar']);
    });
    Route::controller(Admin\OrderController::class)->prefix('pesanan')->name('orders.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{order:id}', 'show')->name('show');
        Route::patch('{order:id}/barang', 'updateItems')->name('items');
        Route::post('{order:id}/konfirmasi', 'confirm')->name('confirm');
        Route::post('{order:id}/tolak', 'reject')->name('reject');
        Route::post('{order:id}/batal', 'cancel')->name('cancel');
        Route::patch('{order:id}/status', 'updateStatus')->name('status');
    });
    Route::get('reseller', [Admin\ResellerController::class, 'index'])->name('resellers.index');
    Route::post('reseller/{reseller}/setujui', [Admin\ResellerController::class, 'approve'])->name('resellers.approve');
    Route::post('reseller/{reseller}/tolak', [Admin\ResellerController::class, 'reject'])->name('resellers.reject');
    Route::resource('level-reseller', Admin\ResellerLevelController::class)->except('show');
    Route::resource('voucher', Admin\VoucherController::class)->except('show');
    Route::get('pengaturan', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('pengaturan', [Admin\SettingController::class, 'update']);
    Route::get('permintaan-restock', Admin\RestockRequestController::class)->name('restock-requests');
    Route::resource('produk', Admin\ProductController::class)->except('show', 'destroy')->parameters(['produk' => 'produk']);
    Route::resource('kategori', Admin\CategoryController::class)->except('show')->parameters(['kategori' => 'kategori']);
});

require __DIR__.'/auth.php';
