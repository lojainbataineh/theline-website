<?php

use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LiveOrdersController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Ops\AuthController;
use App\Http\Controllers\Ops\PrintOrderController;
use App\Http\Controllers\Ops\QrController;
use App\Http\Controllers\Ops\ReceiptController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PointsController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\TableSessionController;
use App\Http\Controllers\WaiterCallController;
use App\Http\Middleware\ReadOnlySession;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Livewire\OrderTracker;
use App\Models\SalesUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Pages keep Baianati Platform's paths (/home, /menu, /checkout, /about, /contact, /terms, /privacy, /product/…)
| so old links and the printed table QR codes (/?table=…&source=qr) keep working.
*/

Route::get('/', fn (Request $request) => redirect()->to('/home'.($request->getQueryString() ? '?'.$request->getQueryString() : '')));

Route::get('/home', [PageController::class, 'home'])->name('home');
Route::get('/menu', [PageController::class, 'menu'])->name('menu');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/branches', [PageController::class, 'branches'])->name('branches');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/refund-policy', [PageController::class, 'refunds'])->name('refunds');

// The customer's orders: "my orders" and one order's tracking page (success screen right after placing it)
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/points', [PointsController::class, 'index'])->name('points');
Route::get('/points/terms', [PointsController::class, 'terms'])->name('points.terms');
// The customer's live order status, polled from every page; reads the session, never writes it (protocol Step 8).
Route::get('/live/orders', LiveOrdersController::class)->middleware(ReadOnlySession::class)->name('orders.live');
Route::livewire('/orders/{order}', OrderTracker::class)->name('orders.show');
// Order notifications (protocol Step 10, item 30): only from the order's own page
Route::post('/orders/{order}/push', [PushSubscriptionController::class, 'store'])->middleware('throttle:10,1,push-subscribe')->name('orders.push');

// "How to order" on the home page: remember pickup (or delivery, when on) for checkout, then open the menu
Route::get('/order/{channel}', function (Request $request, string $channel) {
    $request->session()->put('checkout.method', $channel);

    return redirect()->route('menu');
})->whereIn('channel', ['delivery', 'pickup'])->name('order.channel');

// Language for the whole session (and the platform's own toggle link)
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->whereIn('locale', ['ar', 'en'])->name('locale');
Route::get('/storefront/locale/toggle', [LocaleController::class, 'toggle']);

// Cart (session) for the menu, the item sheet and the story
Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function (): void {
    Route::get('/', 'show')->name('show');
    Route::post('/lines', 'store')->name('lines.store');
    Route::patch('/lines/{key}', 'update')->name('lines.update');
    Route::delete('/lines/{key}', 'destroy')->name('lines.destroy');
    Route::post('/products/{product}/decrement', 'decrement')->whereNumber('product')->name('products.decrement');
});

// QR table session: the people count for the per-person fee
Route::post('/table/people', [TableSessionController::class, 'people'])->middleware('throttle:30,1,table-people')->name('table.people');

// "Call the waiter" from a table session (5-minute cooldown, kept in the session data so a sign-in keeps it)
Route::get('/waiter-calls/status', [WaiterCallController::class, 'status'])->name('waiter.status');
Route::post('/waiter-calls', [WaiterCallController::class, 'store'])->middleware('throttle:10,1,waiter-call')->name('waiter.store');

// Old platform links without a page of their own
Route::get('/product/{slug}', [LegacyRedirectController::class, 'product']);
Route::get('/categories/{category}', [LegacyRedirectController::class, 'category'])->whereNumber('category');
Route::permanentRedirect('/categories', '/menu');
Route::permanentRedirect('/manage-branches', '/contact');

/*
| The shop team: live orders screen (platform "إدارة العمليات"), printable table QR cards, CliQ receipts and print.
*/
Route::prefix('ops')->name('ops.')->middleware('ops.arabic')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    if (app()->environment('local')) {
        Route::post('/dev-login', [AuthController::class, 'devLogin'])->name('dev-login');
    }

    Route::middleware(['auth', 'staff'])->group(function (): void {
        Route::livewire('/', Board::class)->name('board');
        // Table QR cards belong to the sales units, which only the owner manages
        Route::get('/qr', [QrController::class, 'index'])->can('viewAny', SalesUnit::class)->name('qr');
        Route::get('/qr/{salesUnit}.svg', [QrController::class, 'download'])->can('view', 'salesUnit')->name('qr.download');
        Route::get('/orders/{order}/receipt', ReceiptController::class)->name('receipt');
        Route::get('/orders/{order}/print', PrintOrderController::class)->name('print');
    });
});

// «دليل الاستخدام»: the team's user guide, opened from the app with a signed link (UserGuide)
Route::middleware('signed')->group(function (): void {
    Route::get('/guide/images/{file}', [GuideController::class, 'image'])->where('file', '[a-z0-9-]+\.jpg')->name('guide.image');
    Route::get('/guide/{guide}', [GuideController::class, 'show'])->whereIn('guide', ['owner', 'staff'])->name('guide.show');
});

// Web admin (Filament, /admin): Arabic / English switch from the user menu
Route::get('/admin-language', LanguageController::class)->middleware(['auth', 'staff'])->name('admin.language');
