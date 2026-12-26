<?php

use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\Auth\LoginController;
use App\Http\Controllers\Storefront\Auth\RegisterController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CollectionController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\OrderConfirmationController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\TrackOrderController;
use App\Http\Controllers\Storefront\WishlistController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController as AdminProductImageController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StockController as AdminStockController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront (public) — named `store.*`
|--------------------------------------------------------------------------
*/
Route::name('store.')->group(function () {
    // Catalogue
    Route::get('/', HomeController::class)->name('home');
    Route::get('/collections/{slug?}', CollectionController::class)->where('slug', '[a-z0-9-]+')->name('collection');
    Route::get('/products/{slug}', ProductController::class)->where('slug', '[a-z0-9-]+')->name('product');

    Route::get('/search', SearchController::class)->middleware('throttle:search')->name('search');

    // Bag & wishlist (JSON for fetch(); CSRF-protected by the web middleware group). `no-admin`: admins preview, never shop.
    Route::prefix('cart')->name('cart.')->middleware(['no-admin', 'throttle:cart'])->group(function () {
        Route::get('/', [CartController::class, 'show'])->name('show');
        Route::post('/items', [CartController::class, 'add'])->name('add');
        Route::patch('/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('update');
        Route::delete('/items/{item}', [CartController::class, 'remove'])->whereNumber('item')->name('remove');
    });

    Route::prefix('wishlist')->name('wishlist.')->middleware(['no-admin', 'throttle:cart'])->group(function () {
        Route::get('/', [WishlistController::class, 'show'])->name('show');
        Route::post('/toggle', [WishlistController::class, 'toggle'])->name('toggle');
        Route::delete('/items/{item}', [WishlistController::class, 'remove'])->whereNumber('item')->name('remove');
        Route::post('/items/{item}/move', [WishlistController::class, 'moveToCart'])->whereNumber('item')->name('move');
    });

    // COD checkout & confirmation
    Route::get('/checkout', [CheckoutController::class, 'show'])->middleware(['no-admin', 'no-store'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'place'])->middleware(['no-admin', 'throttle:checkout'])->name('checkout.place');
    Route::get('/order/{order}', OrderConfirmationController::class)->where('order', 'KC-[A-Z0-9]{6}')->middleware('no-store')->name('order.confirmation');

    // Public order tracking (order code + matching phone/email)
    Route::get('/track-order', [TrackOrderController::class, 'show'])->name('track');
    Route::post('/track-order', [TrackOrderController::class, 'lookup'])->middleware('throttle:track')->name('track.lookup');

    // Customer account
    Route::get('/account', [AccountController::class, 'show'])->middleware(['no-admin:account', 'no-store'])->name('account');
    Route::post('/account/login', [LoginController::class, 'store'])->middleware(['no-admin:account', 'throttle:login'])->name('login');
    Route::post('/account/register', [RegisterController::class, 'store'])->middleware(['no-admin:account', 'throttle:register'])->name('register');

    Route::middleware(['no-admin:account', 'auth', 'no-store'])->prefix('account')->name('account.')->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/orders/{order}', [AccountController::class, 'order'])->where('order', 'KC-[A-Z0-9]{6}')->name('order');
        Route::put('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::post('/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
        Route::delete('/addresses/{address}', [AccountController::class, 'destroyAddress'])->whereNumber('address')->name('addresses.destroy');
    });

    // Contact
    Route::get('/contact', [ContactController::class, 'show'])->name('contact');
    Route::post('/contact', [ContactController::class, 'send'])->middleware('throttle:contact')->name('contact.send');
});

/*
|--------------------------------------------------------------------------
| Admin (`admin.*`) — login is public (throttled); everything else sits behind `admin`
| (guests → /admin/login, signed-in non-admins → 403, role re-checked in the DB on every request).
| There is deliberately NO admin registration route.
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware('no-store')->group(function () {
    Route::get('/login', [AdminLoginController::class, 'show'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');

        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/pending-count', [AdminOrderController::class, 'pendingCount'])->name('orders.pending-count');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->where('order', 'KC-[A-Z0-9]{6}')->name('orders.show');
        Route::get('/orders/{order}/slip', [AdminOrderController::class, 'slip'])->where('order', 'KC-[A-Z0-9]{6}')->name('orders.slip');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'status'])->where('order', 'KC-[A-Z0-9]{6}')->name('orders.status');

        Route::resource('products', AdminProductController::class)->except('show')->whereNumber('product');
        Route::post('/products/{product}/images', [AdminProductImageController::class, 'store'])->whereNumber('product')->name('products.images.store');
        Route::post('/products/{product}/images/reorder', [AdminProductImageController::class, 'reorder'])->whereNumber('product')->name('products.images.reorder');
        Route::delete('/products/{product}/images/{image}', [AdminProductImageController::class, 'destroy'])->whereNumber(['product', 'image'])->name('products.images.destroy');

        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [AdminCategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');

        Route::get('/stock', [AdminStockController::class, 'index'])->name('stock.index');
        Route::patch('/stock/{variant}', [AdminStockController::class, 'update'])->whereNumber('variant')->name('stock.update');
        Route::patch('/stock/colors/{color}', [AdminStockController::class, 'updateColor'])->whereNumber('color')->name('stock.colors.update');

        Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::patch('/messages/{message}/read', [AdminContactMessageController::class, 'read'])->whereNumber('message')->name('messages.read');
        Route::patch('/messages/{message}/unread', [AdminContactMessageController::class, 'unread'])->whereNumber('message')->name('messages.unread');
        Route::delete('/messages/{message}', [AdminContactMessageController::class, 'destroy'])->whereNumber('message')->name('messages.destroy');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');

        Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});
