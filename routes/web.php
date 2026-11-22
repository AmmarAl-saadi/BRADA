<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\ContactController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\LocaleController;
use App\Http\Controllers\Store\NewsletterController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SearchController;
use App\Http\Controllers\Store\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/language/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/maintenance', fn () => response()->view('store.maintenance', [], 503))->name('store.maintenance');

Route::middleware('store.open')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/shop', [CatalogController::class, 'index'])->name('store.shop');
    Route::get('/category/{category:slug}', [CatalogController::class, 'category'])->name('store.category');
    Route::get('/collections/{collection:slug}', [CatalogController::class, 'collection'])->name('store.collection');
    Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('store.product');

    Route::get('/search', [SearchController::class, 'index'])->name('store.search');
    Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('store.search.suggest');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::get('/cart/mini', [CartController::class, 'mini'])->name('cart.mini');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
    Route::patch('/cart/{item}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{item}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon');
    Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
    Route::post('/cart/shipping', [CartController::class, 'shippingEstimate'])->name('cart.shipping');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:10,1');
    Route::get('/checkout/thank-you/{order:number}', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::get('/contact', [ContactController::class, 'show'])->name('store.contact');
    Route::post('/contact', [ContactController::class, 'store'])->name('store.contact.send')->middleware('throttle:5,1');
    Route::post('/newsletter', [NewsletterController::class, 'store'])->name('store.newsletter');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/product/{product}/review', [ProductController::class, 'review'])->name('store.review.store')->middleware('throttle:5,1');
    Route::post('/product/{product}/notify', [ProductController::class, 'notifyMe'])->name('store.restock.notify')->middleware('throttle:5,1');

    Route::get('/page/{page:slug}', [PageController::class, 'show'])->name('store.page');

    Route::get('/sitemap.xml', SitemapController::class)->name('store.sitemap');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt')->middleware('throttle:6,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store')->middleware('throttle:6,1');
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->name('password.email')->middleware('throttle:3,1');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::patch('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::post('/addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('addresses.default');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/password', [ProfileController::class, 'password'])->name('password.update');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
});
