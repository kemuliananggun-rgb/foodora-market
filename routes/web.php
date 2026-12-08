<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;

use App\Http\Controllers\Admin\ShopController as AdminShopController;
use App\Http\Controllers\Admin\MarketplaceController;
use App\Http\Controllers\Admin\OperationController;

use App\Http\Controllers\Vendor\FinanceController as VendorFinanceController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\InteractionController as VendorInteractionController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\Vendor\ShopSettingController;

use App\Http\Middleware\EnsureSellerEmailVerified;

use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK
|--------------------------------------------------------------------------
*/

Route::get('/', [
    HomeController::class,
    'index'
])->name('home');

Route::get('/products/{product:slug}', [
    HomeController::class,
    'show'
])->name('products.show');

Route::get('/shops/{shop:slug}', [
    HomeController::class,
    'shop'
])->name('shops.show');


/*
|--------------------------------------------------------------------------
| WEBHOOK MIDTRANS
|--------------------------------------------------------------------------
| Dapat diakses oleh server Midtrans tanpa login.
|--------------------------------------------------------------------------
*/

Route::post('/webhooks/midtrans', [
    CheckoutController::class,
    'midtransWebhook'
])->name('webhooks.midtrans');


/*
|--------------------------------------------------------------------------
| PENGGUNA LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [
        DashboardController::class,
        'index'
    ])->name('dashboard');

    Route::get('/dashboard/products', [
        DashboardController::class,
        'products'
    ])->name('dashboard.products');


    /*
    |--------------------------------------------------------------------------
    | PROFIL
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [
        ProfileController::class,
        'edit'
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update'
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class,
        'destroy'
    ])->name('profile.destroy');


    /*
    |--------------------------------------------------------------------------
    | ALAMAT
    |--------------------------------------------------------------------------
    */

    Route::post('/profile/addresses', [
        AddressController::class,
        'store'
    ])->name('addresses.store');

    Route::patch('/profile/addresses/{address}/primary', [
        AddressController::class,
        'setPrimary'
    ])->name('addresses.primary');

    Route::delete('/profile/addresses/{address}', [
        AddressController::class,
        'destroy'
    ])->name('addresses.destroy');


    /*
    |--------------------------------------------------------------------------
    | KERANJANG
    |--------------------------------------------------------------------------
    */

    Route::get('/cart', [
        CartController::class,
        'index'
    ])->name('cart.index');

    Route::post('/cart/{product}', [
        CartController::class,
        'store'
    ])->name('cart.store');

    Route::post('/cart/add/{product}', [
        CartController::class,
        'store'
    ])->name('cart.add');

    Route::patch('/cart/{cart}', [
        CartController::class,
        'update'
    ])->name('cart.update');

    Route::delete('/cart/{cart}', [
        CartController::class,
        'destroy'
    ])->name('cart.destroy');

    Route::delete('/cart/remove/{cart}', [
        CartController::class,
        'destroy'
    ])->name('cart.remove');

    Route::post('/cart/voucher', [
        CartController::class,
        'applyVoucher'
    ])->name('cart.voucher.apply');

    Route::delete('/cart/voucher', [
        CartController::class,
        'removeVoucher'
    ])->name('cart.voucher.remove');


    /*
    |--------------------------------------------------------------------------
    | CHECKOUT
    |--------------------------------------------------------------------------
    */

    Route::get('/checkout', [
        CheckoutController::class,
        'index'
    ])->name('cart.checkout');

    Route::get('/cart/checkout', [
        CheckoutController::class,
        'index'
    ])->name('checkout.index');

    Route::post('/checkout', [
        CheckoutController::class,
        'process'
    ])->name('checkout.process');


    /*
    |--------------------------------------------------------------------------
    | PEMBAYARAN MIDTRANS
    |--------------------------------------------------------------------------
    */

    Route::get('/orders/{order}/pay', [
        CheckoutController::class,
        'pay'
    ])->name('orders.pay');

    Route::get('/orders/{order}/payment-status', [
        CheckoutController::class,
        'checkStatus'
    ])->name('orders.payment-status');

    Route::get('/orders/{order}/sync-payment-status', [
        CheckoutController::class,
        'syncPaymentStatus'
    ])->name('orders.sync-payment-status');

    Route::patch('/orders/{order}/payment-method', [
        CheckoutController::class,
        'changePaymentMethod'
    ])->name('orders.change-payment-method');

    Route::delete('/orders/{order}/cancel', [
        CheckoutController::class,
        'cancelAbandoned'
    ])->name('orders.cancel-abandoned');


    /*
    |--------------------------------------------------------------------------
    | PESANAN PELANGGAN
    |--------------------------------------------------------------------------
    */

    Route::get('/orders', [
        OrderController::class,
        'index'
    ])->name('orders.index');

    Route::get('/orders/{order}', [
        OrderController::class,
        'show'
    ])->name('orders.show');

    Route::patch('/orders/shop/{shopOrder}/receive', [
        OrderController::class,
        'receive'
    ])->name('orders.receive');

    Route::patch('/orders/{order}/complete', [
        OrderController::class,
        'complete'
    ])->name('orders.complete');


    /*
    |--------------------------------------------------------------------------
    | RATING DAN ULASAN
    |--------------------------------------------------------------------------
    */

    Route::post('/orders/{order}/items/{item}/review', [
        ReviewController::class,
        'store'
    ])->name('reviews.store');

    /*
    |--------------------------------------------------------------------------
    | KOMPLAIN DAN RETUR
    |--------------------------------------------------------------------------
    */

    Route::get('/complaints', [
        ComplaintController::class,
        'index'
    ])->name('complaints.index');

    Route::post('/complaints', [
        ComplaintController::class,
        'storeFromForm'
    ])->name('complaints.store-form');

    Route::post('/orders/{order}/shop/{shopOrder}/complaints', [
        ComplaintController::class,
        'store'
    ])->name('orders.complaints.store');


    /*
    |--------------------------------------------------------------------------
    | LIVE CHAT
    |--------------------------------------------------------------------------
    */

    Route::get('/chats', [
        ChatController::class,
        'index'
    ])->name('chats.index');

    Route::get('/chats/conversations', [
        ChatController::class,
        'fetchConversations'
    ])->name('chats.conversations');

    Route::get('/chats/vendor/{shop}', [
        ChatController::class,
        'startVendorChat'
    ])->name('chats.vendor');

    Route::get('/chats/admin-support', [
        ChatController::class,
        'startAdminSupport'
    ])->name('chats.admin-support');

    Route::get('/chats/{conversation}/messages', [
        ChatController::class,
        'fetchMessages'
    ])->name('chats.messages');

    Route::post('/chats/{conversation}/messages', [
        ChatController::class,
        'sendMessage'
    ])
        ->middleware('throttle:60,1')
        ->name('chats.send');


    /*
    |--------------------------------------------------------------------------
    | ADMINISTRATOR CENTER
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {


            /*
            |--------------------------------------------------------------------------
            | KELOLA TOKO SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('shops', [
                AdminShopController::class,
                'index'
            ])->name('shops.index');

            Route::patch('shops/{shop:id}/approve', [
                AdminShopController::class,
                'approve'
            ])->name('shops.approve');

            Route::patch('shops/{shop:id}/deactivate', [
                AdminShopController::class,
                'deactivate'
            ])->name('shops.deactivate');


            Route::get('search', [
                MarketplaceController::class,
                'globalSearch'
            ])->name('search');

            /*
            |--------------------------------------------------------------------------
            | KELOLA PENGGUNA
            |--------------------------------------------------------------------------
            */

            Route::get('users', [
                MarketplaceController::class,
                'users'
            ])->name('users.index');

            Route::patch('users/{user}/toggle-block', [
                MarketplaceController::class,
                'toggleUserBlock'
            ])->name('users.toggle-block');

            Route::delete('users/{user}', [
                MarketplaceController::class,
                'destroyUser'
            ])->name('users.destroy');


            /*
            |--------------------------------------------------------------------------
            | KELOLA PRODUK
            |--------------------------------------------------------------------------
            */

            Route::get('products', [
                MarketplaceController::class,
                'products'
            ])->name('products.index');

            Route::patch('products/{product:id}/toggle', [
                MarketplaceController::class,
                'toggleProduct'
            ])->name('products.toggle');


            /*
            |--------------------------------------------------------------------------
            | KELOLA KATEGORI
            |--------------------------------------------------------------------------
            */

            Route::get('categories', [
                MarketplaceController::class,
                'categories'
            ])->name('categories.index');

            Route::post('categories', [
                MarketplaceController::class,
                'storeCategory'
            ])->name('categories.store');

            Route::patch('categories/{category:id}', [
                MarketplaceController::class,
                'updateCategory'
            ])->name('categories.update');

            Route::delete('categories/{category:id}', [
                MarketplaceController::class,
                'destroyCategory'
            ])->name('categories.destroy');


            /*
            |--------------------------------------------------------------------------
            | KELOLA PESANAN
            |--------------------------------------------------------------------------
            */

            Route::get('orders', [
                MarketplaceController::class,
                'orders'
            ])->name('orders.index');

            Route::get('orders/{order}', [
                MarketplaceController::class,
                'showOrder'
            ])->name('orders.show');


            /*
            |--------------------------------------------------------------------------
            | KELOLA PEMBAYARAN
            |--------------------------------------------------------------------------
            */

            Route::get('payments', [
                MarketplaceController::class,
                'payments'
            ])->name('payments.index');

            Route::put('payments/gateway', [
                MarketplaceController::class,
                'updateGatewaySettings'
            ])->name('payments.gateway.update');


            /*
            |--------------------------------------------------------------------------
            | PANTAU PENGIRIMAN & KURIR
            |--------------------------------------------------------------------------
            */

            Route::get('shipments', [
                MarketplaceController::class,
                'shipments'
            ])->name('shipments.index');

            Route::patch('couriers/{courier}/toggle', [
                MarketplaceController::class,
                'toggleCourier'
            ])->name('couriers.toggle');


            /*
            |--------------------------------------------------------------------------
            | KOMISI
            |--------------------------------------------------------------------------
            */

            Route::get('commissions', [
                OperationController::class,
                'commissions'
            ])->name('commissions.index');

            Route::put('commissions/default', [
                OperationController::class,
                'updateDefaultCommission'
            ])->name('commissions.default');

            Route::patch('commissions/categories/{category}', [
                OperationController::class,
                'updateCategoryCommission'
            ])->name('commissions.category');


            /*
            |--------------------------------------------------------------------------
            | PENCAIRAN DANA
            |--------------------------------------------------------------------------
            */

            Route::get('payouts', [
                OperationController::class,
                'payouts'
            ])->name('payouts.index');

            Route::patch('payouts/{payout}/approve', [
                OperationController::class,
                'approvePayout'
            ])->name('payouts.approve');

            Route::patch('payouts/{payout}/reject', [
                OperationController::class,
                'rejectPayout'
            ])->name('payouts.reject');


            /*
            |--------------------------------------------------------------------------
            | RETUR & PENGADUAN
            |--------------------------------------------------------------------------
            */

            Route::get('complaints', [
                OperationController::class,
                'complaints'
            ])->name('complaints.index');

            Route::patch('complaints/{complaint}/refund', [
                OperationController::class,
                'refundComplaint'
            ])->name('complaints.refund');

            Route::patch('complaints/{complaint}/reject', [
                OperationController::class,
                'rejectComplaint'
            ])->name('complaints.reject');


            /*
            |--------------------------------------------------------------------------
            | VOUCHER & FLASH SALE
            |--------------------------------------------------------------------------
            */

            Route::get('promotions', [
                OperationController::class,
                'promotions'
            ])->name('promotions.index');

            Route::post('vouchers', [
                OperationController::class,
                'storeVoucher'
            ])->name('vouchers.store');

            Route::patch('vouchers/{voucher}/toggle', [
                OperationController::class,
                'toggleVoucher'
            ])->name('vouchers.toggle');

            Route::post('flash-sales', [
                OperationController::class,
                'storeFlashSale'
            ])->name('flash-sales.store');

            Route::patch('flash-sales/{promotion}/toggle', [
                OperationController::class,
                'toggleFlashSale'
            ])->name('flash-sales.toggle');


            /*
            |--------------------------------------------------------------------------
            | LAPORAN & PENGATURAN
            |--------------------------------------------------------------------------
            */

            Route::get('reports', [
                MarketplaceController::class,
                'reports'
            ])->name('reports.index');

            Route::get('settings', [
                MarketplaceController::class,
                'settings'
            ])->name('settings.index');

            Route::put('settings', [
                MarketplaceController::class,
                'updateSettings'
            ])->name('settings.update');


            /*
            |--------------------------------------------------------------------------
            | BANTUAN PENGGUNA
            |--------------------------------------------------------------------------
            */

            Route::get('chats', [
                ChatController::class,
                'adminIndex'
            ])->name('chats.index');

        });


    /*
    |--------------------------------------------------------------------------
    | SELLER CENTER
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:vendor',
        EnsureSellerEmailVerified::class,
    ])
        ->prefix('seller')
        ->name('vendor.')
        ->group(function () {

            Route::get('/', function () {
                return redirect()->route('vendor.dashboard');
            })->name('index');

            Route::get('dashboard', [
                VendorDashboardController::class,
                'index'
            ])->name('dashboard');

            /*
            |--------------------------------------------------------------------------
            | PRODUK SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('products', [
                VendorProductController::class,
                'index'
            ])->name('products.index');

            Route::get('products/create', [
                VendorProductController::class,
                'create'
            ])->name('products.create');

            Route::post('products', [
                VendorProductController::class,
                'store'
            ])->name('products.store');

            Route::get('products/{product}/edit', [
                VendorProductController::class,
                'edit'
            ])->name('products.edit');

            Route::match(
                ['put', 'patch'],
                'products/{product}',
                [
                    VendorProductController::class,
                    'update'
                ]
            )->name('products.update');

            Route::delete('products/{product}', [
                VendorProductController::class,
                'destroy'
            ])->name('products.destroy');


            /*
            |--------------------------------------------------------------------------
            | PESANAN SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('orders', [
                VendorOrderController::class,
                'index'
            ])->name('orders.index');

            Route::patch('orders/{shopOrder}/ship', [
                VendorOrderController::class,
                'ship'
            ])->name('orders.ship');

            Route::patch('orders/{order}/status', [
                VendorOrderController::class,
                'updateStatus'
            ])->name('orders.update-status');


            /*
            |--------------------------------------------------------------------------
            | CHAT SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('chats', [
                ChatController::class,
                'vendorIndex'
            ])->name('chats.index');


            /*
            |--------------------------------------------------------------------------
            | SALDO & PENCAIRAN DANA SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('finance', [
                VendorFinanceController::class,
                'index'
            ])->name('finance.index');

            Route::get('finance/payout', function () {
                return redirect()->route('vendor.finance.index');
            })->name('finance.payout.redirect');

            Route::post('finance/payout', [
                VendorFinanceController::class,
                'requestPayout'
            ])->name('finance.payout');


            /*
            |--------------------------------------------------------------------------
            | ULASAN & KOMPLAIN SELLER
            |--------------------------------------------------------------------------
            */

            Route::get('interactions', [
                VendorInteractionController::class,
                'index'
            ])->name('interactions.index');

            Route::patch('interactions/reviews/{review}/reply', [
                VendorInteractionController::class,
                'replyReview'
            ])->name('interactions.reviews.reply');

            Route::patch('interactions/complaints/{complaint}/respond', [
                VendorInteractionController::class,
                'respondComplaint'
            ])->name('interactions.complaints.respond');


            /*
            |--------------------------------------------------------------------------
            | PENGATURAN TOKO & PEMBAYARAN
            |--------------------------------------------------------------------------
            */

            Route::get('settings', [
                ShopSettingController::class,
                'edit'
            ])->name('settings.edit');

            Route::put('settings', [
                ShopSettingController::class,
                'update'
            ])->name('settings.update');

            Route::get('payment-settings', [
                ShopSettingController::class,
                'editPayment'
            ])->name('payment-settings.edit');

            Route::put('payment-settings', [
                ShopSettingController::class,
                'updatePayment'
            ])->name('payment-settings.update');

        });

});


/*
|--------------------------------------------------------------------------
| AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';