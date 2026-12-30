<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ContactMessageController;
use App\Http\Controllers\Api\V1\CountsController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\GuideController;
use App\Http\Controllers\Api\V1\LiveController;
use App\Http\Controllers\Api\V1\LoyaltyController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\ReceivingController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SalesUnitController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\ShopStatusController;
use App\Http\Controllers\Api\V1\WaiterCallController;
use Illuminate\Support\Facades\Route;

/*
| API for the shop's dashboard app (Flutter, Android first). Sanctum bearer tokens; team accounts only.
| Documented in docs/API.md.
*/
Route::prefix('v1')->name('api.v1.')->middleware('api.locale')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1,api-login')->name('login');

    Route::middleware(['auth:sanctum', 'staff', 'throttle:120,1,api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        // «دليل الاستخدام»: a signed link to the reader's user guide (owner or staff)
        Route::get('/guide-link', GuideController::class)->name('guide-link');

        Route::get('/live', LiveController::class)->name('live');
        // The numbers on the side menu's badges, each account's own sections only
        Route::get('/counts', CountsController::class)->name('counts');

        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/today', [OrderController::class, 'today'])->name('orders.today');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/accept', [OrderController::class, 'accept'])->name('orders.accept');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/time', [OrderController::class, 'time'])->name('orders.time');
        Route::post('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');

        Route::get('/settings/receiving', [ReceivingController::class, 'show'])->name('receiving.show');
        Route::put('/settings/receiving', [ReceivingController::class, 'update'])->name('receiving.update');
        Route::get('/settings/status', [ShopStatusController::class, 'show'])->name('status.show');
        Route::put('/settings/status', [ShopStatusController::class, 'update'])->name('status.update');

        // Owner only, like the web admin: staff are refused here (403), not just hidden in the app.
        Route::middleware('owner')->group(function (): void {
            Route::get('/products/categories', [ProductController::class, 'categories'])->name('products.categories');
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::put('/products/{product}/options', [ProductController::class, 'options'])->name('products.options');
            Route::post('/products/{product}/image', [ProductController::class, 'image'])->name('products.image');

            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::put('/categories/{category}/visibility', [CategoryController::class, 'visibility'])->name('categories.visibility');
            Route::post('/categories/{category}/image', [CategoryController::class, 'image'])->name('categories.image');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');

            Route::get('/sales-units', [SalesUnitController::class, 'index'])->name('sales-units.index');
            Route::post('/sales-units', [SalesUnitController::class, 'store'])->name('sales-units.store');
            Route::patch('/sales-units/{salesUnit}', [SalesUnitController::class, 'update'])->name('sales-units.update');
            Route::delete('/sales-units/{salesUnit}', [SalesUnitController::class, 'destroy'])->name('sales-units.destroy');
            Route::get('/sales-units/{salesUnit}/qr', [SalesUnitController::class, 'qr'])->name('sales-units.qr');

            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
            Route::get('/customers/{customer}/loyalty', [LoyaltyController::class, 'customer'])->name('customers.loyalty');

            // Loyalty points (FEATURE-REVIEW item 13): an owner with the "manage loyalty" permission only.
            Route::middleware('loyalty')->prefix('loyalty')->name('loyalty.')->group(function (): void {
                Route::get('/settings', [LoyaltyController::class, 'settings'])->name('settings.show');
                Route::put('/settings', [LoyaltyController::class, 'updateSettings'])->name('settings.update');
                Route::get('/example', [LoyaltyController::class, 'example'])->name('example');
                Route::post('/redeem-preview', [LoyaltyController::class, 'redeemPreview'])->name('redeem-preview');
                Route::get('/products', [LoyaltyController::class, 'products'])->name('products');
                Route::get('/rewards', [LoyaltyController::class, 'rewards'])->name('rewards.index');
                Route::post('/rewards', [LoyaltyController::class, 'store'])->name('rewards.store');
                Route::put('/rewards/order', [LoyaltyController::class, 'reorder'])->name('rewards.reorder');
                Route::patch('/rewards/{reward}', [LoyaltyController::class, 'update'])->name('rewards.update');
                Route::put('/rewards/{reward}/active', [LoyaltyController::class, 'active'])->name('rewards.active');
                Route::post('/rewards/{reward}/image', [LoyaltyController::class, 'image'])->name('rewards.image');
                Route::delete('/rewards/{reward}', [LoyaltyController::class, 'destroy'])->name('rewards.destroy');
                Route::get('/adjustments', [LoyaltyController::class, 'adjustments'])->name('adjustments');
                Route::get('/balances', [LoyaltyController::class, 'balances'])->name('balances');
            });
            Route::post('/customers/{customer}/loyalty/adjust', [LoyaltyController::class, 'adjust'])->middleware('loyalty')->name('customers.loyalty.adjust');

            Route::get('/ratings', [RatingController::class, 'index'])->name('ratings.index');
            Route::put('/ratings/{rating}/status', [RatingController::class, 'status'])->name('ratings.status');

            Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
            Route::patch('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
            Route::put('/branches/{branch}/active', [BranchController::class, 'active'])->name('branches.active');
            Route::post('/branches/{branch}/image', [BranchController::class, 'image'])->name('branches.image');
            Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');

            Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
            Route::post('/contact-messages/{contactMessage}/read', [ContactMessageController::class, 'read'])->name('contact-messages.read');
            Route::post('/contact-messages/{contactMessage}/replied', [ContactMessageController::class, 'replied'])->name('contact-messages.replied');
            Route::delete('/contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');

            Route::get('/settings/{group}', [SettingsController::class, 'show'])->whereIn('group', SettingsController::GROUPS)->name('settings.show');
            Route::put('/settings/{group}', [SettingsController::class, 'update'])->whereIn('group', SettingsController::GROUPS)->name('settings.update');
        });

        Route::get('/waiter-calls', [WaiterCallController::class, 'index'])->name('waiter-calls.index');
        Route::post('/waiter-calls/{waiterCall}/handle', [WaiterCallController::class, 'handle'])->name('waiter-calls.handle');

        Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::delete('/devices', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });
});
