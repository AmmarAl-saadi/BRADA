<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AppearanceController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SetupController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\AttributeController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:5,1');
    });

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

        Route::get('change-password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::post('change-password', [PasswordController::class, 'update'])->name('password.update');

        Route::get('setup', [SetupController::class, 'index'])->name('setup');
        Route::post('setup', [SetupController::class, 'store'])->name('setup.store');

        /* ---------------------------------------------------------- Catalog */
        Route::middleware('permission:products.view')->group(function () {
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/create', [ProductController::class, 'create'])->middleware('permission:products.manage')->name('products.create');
            Route::get('products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.manage')->name('products.edit');
            Route::get('products/{product}/duplicate', [ProductController::class, 'duplicate'])->middleware('permission:products.manage')->name('products.duplicate');
        });

        Route::middleware('permission:products.manage')->group(function () {
            Route::post('products', [ProductController::class, 'store'])->name('products.store');
            Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
            Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
            Route::post('products/{product}/images', [ProductController::class, 'uploadImages'])->name('products.images.store');
            Route::patch('products/{product}/images/{image}', [ProductController::class, 'updateImage'])->name('products.images.update');
            Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');
            Route::post('products/{product}/variants/generate', [ProductController::class, 'generateVariants'])->name('products.variants.generate');
        });

        Route::middleware('permission:categories.manage')->group(function () {
            Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
            Route::post('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
        });

        Route::middleware('permission:brands.manage')->group(function () {
            Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
            Route::post('brands', [BrandController::class, 'store'])->name('brands.store');
            Route::put('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
            Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
        });

        Route::middleware('permission:collections.manage')->group(function () {
            Route::get('collections', [CollectionController::class, 'index'])->name('collections.index');
            Route::post('collections', [CollectionController::class, 'store'])->name('collections.store');
            Route::put('collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
            Route::delete('collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');
        });

        Route::middleware('permission:attributes.manage')->group(function () {
            Route::get('attributes', [AttributeController::class, 'index'])->name('attributes.index');
            Route::post('attributes/colors', [AttributeController::class, 'storeColor'])->name('attributes.colors.store');
            Route::put('attributes/colors/{color}', [AttributeController::class, 'updateColor'])->name('attributes.colors.update');
            Route::delete('attributes/colors/{color}', [AttributeController::class, 'destroyColor'])->name('attributes.colors.destroy');
            Route::post('attributes/size-groups', [AttributeController::class, 'storeGroup'])->name('attributes.groups.store');
            Route::delete('attributes/size-groups/{group}', [AttributeController::class, 'destroyGroup'])->name('attributes.groups.destroy');
            Route::post('attributes/sizes', [AttributeController::class, 'storeSize'])->name('attributes.sizes.store');
            Route::put('attributes/sizes/{size}', [AttributeController::class, 'updateSize'])->name('attributes.sizes.update');
            Route::delete('attributes/sizes/{size}', [AttributeController::class, 'destroySize'])->name('attributes.sizes.destroy');
        });

        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
            Route::get('inventory/export', [InventoryController::class, 'export'])->name('inventory.export');
            Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        });

        Route::middleware('permission:inventory.manage')->group(function () {
            Route::patch('inventory/{variant}', [InventoryController::class, 'update'])->name('inventory.update');
            Route::post('inventory/import', [InventoryController::class, 'import'])->name('inventory.import');
        });

        /* ------------------------------------------------------------ Sales */
        Route::middleware('permission:orders.view')->group(function () {
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::get('orders/{order}/packing-slip', [OrderController::class, 'packingSlip'])->name('orders.packing');
        });

        Route::middleware('permission:orders.manage')->group(function () {
            Route::patch('orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
            Route::patch('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->name('orders.refund');
            Route::post('orders/{order}/paid', [OrderController::class, 'markPaid'])->name('orders.paid');
            Route::post('orders/{order}/email', [OrderController::class, 'email'])->name('orders.email');
        });

        Route::middleware('permission:customers.view')->group(function () {
            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/export', [CustomerController::class, 'export'])->name('customers.export');
            Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        });

        Route::middleware('permission:customers.manage')->group(function () {
            Route::patch('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::post('customers/{customer}/block', [CustomerController::class, 'toggleBlock'])->name('customers.block');
        });

        Route::get('reviews', [ReviewController::class, 'index'])->middleware('permission:reviews.manage')->name('reviews.index');
        Route::middleware('permission:reviews.manage')->group(function () {
            Route::patch('reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
        });

        Route::middleware('permission:coupons.manage')->group(function () {
            Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
            Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
            Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
            Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
        });

        /* ---------------------------------------------------------- Website */
        Route::middleware('permission:homepage.manage')->group(function () {
            Route::get('homepage', [HomepageController::class, 'index'])->name('homepage.index');
            Route::post('homepage', [HomepageController::class, 'store'])->name('homepage.store');
            Route::put('homepage/{section}', [HomepageController::class, 'update'])->name('homepage.update');
            Route::delete('homepage/{section}', [HomepageController::class, 'destroy'])->name('homepage.destroy');
            Route::post('homepage/reorder', [HomepageController::class, 'reorder'])->name('homepage.reorder');
            Route::post('homepage/{section}/toggle', [HomepageController::class, 'toggle'])->name('homepage.toggle');
        });

        Route::middleware('permission:banners.manage')->group(function () {
            Route::get('banners', [BannerController::class, 'index'])->name('banners.index');
            Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
            Route::put('banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
            Route::delete('banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');
        });

        Route::middleware('permission:menus.manage')->group(function () {
            Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
            Route::post('menus/{menu}/items', [MenuController::class, 'storeItem'])->name('menus.items.store');
            Route::put('menus/items/{item}', [MenuController::class, 'updateItem'])->name('menus.items.update');
            Route::delete('menus/items/{item}', [MenuController::class, 'destroyItem'])->name('menus.items.destroy');
            Route::post('menus/{menu}/reorder', [MenuController::class, 'reorder'])->name('menus.reorder');
        });

        Route::middleware('permission:pages.manage')->group(function () {
            Route::get('pages', [PageController::class, 'index'])->name('pages.index');
            Route::get('pages/create', [PageController::class, 'create'])->name('pages.create');
            Route::post('pages', [PageController::class, 'store'])->name('pages.store');
            Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
            Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
            Route::delete('pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
        });

        Route::middleware('permission:appearance.manage')->group(function () {
            Route::get('appearance', [AppearanceController::class, 'index'])->name('appearance.index');
            Route::put('appearance', [AppearanceController::class, 'update'])->name('appearance.update');
            Route::post('appearance/publish', [AppearanceController::class, 'publish'])->name('appearance.publish');
            Route::post('appearance/preset', [AppearanceController::class, 'preset'])->name('appearance.preset');
            Route::post('appearance/reset', [AppearanceController::class, 'reset'])->name('appearance.reset');
        });

        Route::middleware('permission:media.manage')->group(function () {
            Route::get('media', [MediaController::class, 'index'])->name('media.index');
            Route::post('media', [MediaController::class, 'store'])->name('media.store');
            Route::patch('media/{medium}', [MediaController::class, 'update'])->name('media.update');
            Route::delete('media/{medium}', [MediaController::class, 'destroy'])->name('media.destroy');
        });

        /* ----------------------------------------------------------- Settings */
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings/{group}', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings/{group}', [SettingController::class, 'update'])->name('settings.update');
        });

        /* --------------------------------------------------------------- Team */
        Route::middleware('permission:staff.manage')->group(function () {
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('staff/{user}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{user}', [StaffController::class, 'update'])->name('staff.update');
            Route::delete('staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
        });

        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
            Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        Route::get('activity', [ActivityLogController::class, 'index'])->middleware('permission:activity.view')->name('activity.index');

        Route::middleware('permission:inbox.manage')->group(function () {
            Route::get('inbox', [ContactMessageController::class, 'index'])->name('inbox.index');
            Route::get('inbox/{message}', [ContactMessageController::class, 'show'])->name('inbox.show');
            Route::delete('inbox/{message}', [ContactMessageController::class, 'destroy'])->name('inbox.destroy');
            Route::get('subscribers', [NewsletterController::class, 'index'])->name('subscribers.index');
            Route::get('subscribers/export', [NewsletterController::class, 'export'])->name('subscribers.export');
            Route::delete('subscribers/{subscriber}', [NewsletterController::class, 'destroy'])->name('subscribers.destroy');
        });
    });
});
