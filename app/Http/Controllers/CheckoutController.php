<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\Voucher;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public const SERVICE_FEE = 0;

    /*
    |--------------------------------------------------------------------------
    | HALAMAN CHECKOUT
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $user = Auth::user();

        $carts = Cart::with([
            'product.shop',
            'variant',
        ])
            ->where('user_id', $user->id)
            ->get();

        if ($carts->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang belanjamu masih kosong.');
        }

        $groupedCarts = $carts->groupBy(
            fn ($item) => $item->product->shop_id
        );

        $subtotal = $carts->sum(
            fn ($item) => $item->unit_price * $item->quantity
        );

        $totalShipping = 0;
        $serviceFee = 0;

        $availableVouchers = collect();
        $appliedVoucher = null;
        $discountAmount = 0;

        if (Schema::hasTable('vouchers')) {
            $availableVouchers = Voucher::active()
                ->orderBy('min_purchase')
                ->get();

            $voucherCode = session('cart_voucher_code');
            if ($voucherCode) {
                $candidate = Voucher::active()
                    ->where('code', $voucherCode)
                    ->first();

                if ($candidate && $candidate->isAvailableFor((int) $subtotal)) {
                    $appliedVoucher = $candidate;
                    $discountAmount = $candidate->calculateDiscount((int) $subtotal, 0);
                } else {
                    session()->forget('cart_voucher_code');
                }
            }
        }

        $grandTotal = max(0, $subtotal - $discountAmount);

        $addresses = $user->addresses()
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        $availableChannels = $this->resolveAvailableChannels(
            $groupedCarts
        );

        return view('cart.checkout', compact(
            'groupedCarts',
            'subtotal',
            'totalShipping',
            'serviceFee',
            'discountAmount',
            'appliedVoucher',
            'availableVouchers',
            'grandTotal',
            'addresses',
            'availableChannels'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | PROSES CHECKOUT
    |--------------------------------------------------------------------------
    */

    public function process(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => [
                'required',
                'string',
                'max:255',
            ],
            'recipient_phone' => [
                'required',
                'string',
                'max:30',
            ],
            'shipping_province' => [
                'required',
                'string',
                'max:100',
            ],
            'shipping_city' => [
                'required',
                'string',
                'max:100',
            ],
            'shipping_district' => [
                'required',
                'string',
                'max:100',
            ],
            'shipping_village' => [
                'required',
                'string',
                'max:100',
            ],
            'shipping_postal_code' => [
                'required',
                'string',
                'max:10',
            ],
            'shipping_address' => [
                'required',
                'string',
                'max:500',
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'payment_method' => [
                'required',
                'in:cod,ewallet,bank_transfer,qris,credit_card',
            ],
            'payment_channel' => [
                'required',
                'in:dana,gopay,ovo,bca,bri,bni,qris,credit_card,cod',
            ],
            'voucher_code' => [
                'nullable',
                'string',
                'max:50',
            ],
        ]);

        $user = Auth::user();

        $carts = Cart::with([
            'product.shop',
            'variant',
        ])
            ->where('user_id', $user->id)
            ->get();

        if ($carts->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang belanjamu kosong.');
        }

        foreach ($carts as $cartItem) {
            if (!$cartItem->product || !$cartItem->product->shop) {
                throw ValidationException::withMessages([
                    'cart' => 'Produk atau toko sudah tidak tersedia.',
                ]);
            }
        }

        $groupedCarts = $carts->groupBy(
            fn ($item) => $item->product->shop_id
        );

        $availableChannels = $this->resolveAvailableChannels(
            $groupedCarts
        );

        $channel = $validated['payment_channel'];

        if (!in_array($channel, $availableChannels, true)) {
            return back()
                ->withErrors([
                    'payment_channel' => 'Metode pembayaran tidak tersedia di toko yang dipilih.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KESESUAIAN METODE PEMBAYARAN
        |--------------------------------------------------------------------------
        */

        $paymentMethodMapping = [
            'cod' => 'cod',
            'dana' => 'ewallet',
            'gopay' => 'ewallet',
            'ovo' => 'ewallet',
            'bca' => 'bank_transfer',
            'bri' => 'bank_transfer',
            'bni' => 'bank_transfer',
            'qris' => 'qris',
            'credit_card' => 'credit_card',
        ];

        if ($paymentMethodMapping[$channel] !== $validated['payment_method']) {
            return back()
                ->withErrors([
                    'payment_method' => 'Metode pembayaran tidak sesuai dengan pilihan pembayaran.',
                ])
                ->withInput();
        }

        /*
        |--------------------------------------------------------------------------
        | MEMBUAT PESANAN DAN MENGURANGI STOK
        |--------------------------------------------------------------------------
        */

        $requestedVoucherCode = strtoupper(trim((string) ($validated['voucher_code'] ?? session('cart_voucher_code', ''))));

        $order = DB::transaction(function () use (
            $validated,
            $user,
            $groupedCarts,
            $channel,
            $requestedVoucherCode
        ) {
            $totalPrice = 0;

            /*
            |--------------------------------------------------------------------------
            | VALIDASI DAN KUNCI STOK
            |--------------------------------------------------------------------------
            */

            foreach ($groupedCarts as $items) {
                foreach ($items as $cartItem) {
                    $product = Product::whereKey($cartItem->product_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        array_key_exists('is_active', $product->getAttributes()) &&
                        !$product->is_active
                    ) {
                        throw ValidationException::withMessages([
                            'cart' => 'Produk ' . $product->name . ' sudah tidak tersedia.',
                        ]);
                    }

                    if ($cartItem->quantity < 1) {
                        throw ValidationException::withMessages([
                            'cart' => 'Jumlah produk tidak valid.',
                        ]);
                    }

                    if ($cartItem->variant) {
                        $variant = ProductVariant::whereKey($cartItem->product_variant_id)
                            ->where('product_id', $product->id)
                            ->lockForUpdate()
                            ->first();

                        if (!$variant) {
                            throw ValidationException::withMessages([
                                'cart' => 'Varian produk ' . $product->name . ' sudah tidak tersedia.',
                            ]);
                        }

                        if ($variant->stock < $cartItem->quantity) {
                            throw ValidationException::withMessages([
                                'cart' => 'Stok varian ' . $product->name . ' tidak mencukupi.',
                            ]);
                        }
                    } else {
                        if ($product->stock < $cartItem->quantity) {
                            throw ValidationException::withMessages([
                                'cart' => 'Stok produk ' . $product->name . ' tidak mencukupi.',
                            ]);
                        }
                    }

                    if (!is_numeric($cartItem->unit_price) || $cartItem->unit_price < 0) {
                        throw ValidationException::withMessages([
                            'cart' => 'Harga produk tidak valid.',
                        ]);
                    }

                    $totalPrice += $cartItem->unit_price * $cartItem->quantity;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | TOTAL PEMBAYARAN (TANPA ONGKIR & TANPA BIAYA LAYANAN)
            |--------------------------------------------------------------------------
            */

            $shippingPerShop = 0;
            $totalShipping = 0;
            $serviceFee = 0;

            $appliedVoucher = null;
            $discountAmount = 0;

            if ($requestedVoucherCode !== '' && Schema::hasTable('vouchers')) {
                $appliedVoucher = Voucher::where('code', $requestedVoucherCode)
                    ->lockForUpdate()
                    ->first();

                if (!$appliedVoucher || !$appliedVoucher->isAvailableFor((int) $totalPrice)) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Voucher tidak valid atau tidak memenuhi syarat minimal belanja.',
                    ]);
                }

                $discountAmount = $appliedVoucher->calculateDiscount((int) $totalPrice, 0);
                $appliedVoucher->increment('used_count');
            }

            $grandTotal = max(0, $totalPrice - $discountAmount);

            /*
            |--------------------------------------------------------------------------
            | MEMBUAT ORDER UTAMA
            |--------------------------------------------------------------------------
            */

            $order = Order::create([
                'user_id' => $user->id,
                'invoice_number' => 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                'recipient_name' => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],
                'shipping_province' => $validated['shipping_province'],
                'shipping_city' => $validated['shipping_city'],
                'shipping_district' => $validated['shipping_district'],
                'shipping_village' => $validated['shipping_village'],
                'shipping_postal_code' => $validated['shipping_postal_code'],
                'shipping_address' => $validated['shipping_address'],
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'total_price' => $totalPrice,
                'shipping_cost' => $totalShipping,
                'service_fee' => $serviceFee,
                'voucher_id' => $appliedVoucher?->id,
                'voucher_code' => $appliedVoucher?->code,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'payment_method' => $channel === 'cod' ? 'cod' : 'midtrans',
                'payment_channel' => $channel,
                'payment_va_number' => null,
                'payment_deeplink' => null,
                'payment_qr_url' => null,
                'snap_token' => null,
                'payment_status' => $channel === 'cod' ? 'pending' : 'unpaid',
                'payment_expires_at' => $channel === 'cod' ? null : now()->addHours(24),
            ]);

            /*
            |--------------------------------------------------------------------------
            | MEMBUAT PESANAN SETIAP TOKO
            |--------------------------------------------------------------------------
            */

            foreach ($groupedCarts as $shopId => $items) {
                $shopSubtotal = $items->sum(
                    fn ($item) => $item->unit_price * $item->quantity
                );

                $shopOrder = ShopOrder::create([
                    'order_id' => $order->id,
                    'shop_id' => $shopId,
                    'sub_invoice' => 'SUB-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
                    'subtotal' => $shopSubtotal,
                    'shipping_cost' => $shippingPerShop,
                    'status' => $channel === 'cod' ? 'processing' : 'pending_payment',
                ]);

                /*
                |--------------------------------------------------------------------------
                | DETAIL ITEM PESANAN
                |--------------------------------------------------------------------------
                */

                foreach ($items as $cartItem) {
                    $shopOrder->items()->create([
                        'product_id' => $cartItem->product_id,
                        'product_variant_id' => $cartItem->product_variant_id,
                        'product_name' => $cartItem->product->name,
                        'variant_label' => $cartItem->variant?->label,
                        'price' => $cartItem->unit_price,
                        'quantity' => $cartItem->quantity,
                        'subtotal' => $cartItem->unit_price * $cartItem->quantity,
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | MENGURANGI STOK
                    |--------------------------------------------------------------------------
                    */

                    if ($cartItem->variant) {
                        ProductVariant::whereKey($cartItem->product_variant_id)
                            ->decrement('stock', $cartItem->quantity);

                        Product::whereKey($cartItem->product_id)
                            ->decrement('stock', $cartItem->quantity);
                    } else {
                        Product::whereKey($cartItem->product_id)
                            ->decrement('stock', $cartItem->quantity);
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | HAPUS KERANJANG SETELAH PESANAN TERSIMPAN
            |--------------------------------------------------------------------------
            */

            Cart::where('user_id', $user->id)->delete();
            session()->forget('cart_voucher_code');

            return $order;
        });

        /*
        |--------------------------------------------------------------------------
        | PEMBAYARAN COD
        |--------------------------------------------------------------------------
        */

        if ($channel === 'cod') {
            return redirect()
                ->route('orders.show', $order)
                ->with('status', 'Pesanan COD berhasil dibuat.');
        }

        /*
        |--------------------------------------------------------------------------
        | MEMBUAT SNAP TOKEN MIDTRANS
        |--------------------------------------------------------------------------
        */

        try {
            $this->createSnapToken($order);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('orders.pay', $order)
                ->with('error', 'Pesanan berhasil dibuat, tetapi token pembayaran gagal dibuat. Silakan coba kembali.');
        }

        return redirect()->route('orders.pay', $order);
    }

    /*
    |--------------------------------------------------------------------------
    | MEMBUAT SNAP TOKEN MIDTRANS
    |--------------------------------------------------------------------------
    */

    private function createSnapToken(Order $order): void
    {
        $serverKey = config('services.midtrans.server_key');

        if (empty($serverKey)) {
            throw new \RuntimeException('Midtrans Server Key belum dikonfigurasi.');
        }

        $apiUrl = rtrim(config('services.midtrans.api_url'), '/');

        if (empty($apiUrl)) {
            throw new \RuntimeException('Midtrans API URL belum dikonfigurasi.');
        }

        $order->load('user', 'shopOrders.items');

        $paymentMapping = [
            'dana' => ['dana'],
            'gopay' => ['gopay'],
            'ovo' => ['ovo'],
            'bca' => ['bca_va'],
            'bri' => ['bri_va'],
            'bni' => ['bni_va'],
            'qris' => ['qris'],
            'credit_card' => ['credit_card'],
        ];

        $enabledPayments = $paymentMapping[$order->payment_channel] ?? [];

        if (empty($enabledPayments)) {
            throw new \RuntimeException('Metode pembayaran Midtrans tidak valid.');
        }

        $itemDetails = [];

        foreach ($order->shopOrders as $shopOrder) {
            foreach ($shopOrder->items as $item) {
                $itemDetails[] = [
                    'id' => (string) $item->product_id,
                    'price' => (int) round((float) $item->price),
                    'quantity' => (int) $item->quantity,
                    'name' => Str::limit($item->product_name, 50),
                ];
            }

            if ((int) round((float) $shopOrder->shipping_cost) > 0) {
                $itemDetails[] = [
                    'id' => 'SHIPPING-' . $shopOrder->id,
                    'price' => (int) round((float) $shopOrder->shipping_cost),
                    'quantity' => 1,
                    'name' => 'Ongkos Kirim',
                ];
            }
        }

        if ((int) ($order->service_fee ?? 0) > 0) {
            $itemDetails[] = [
                'id' => 'SERVICE-FEE',
                'price' => (int) $order->service_fee,
                'quantity' => 1,
                'name' => 'Biaya Layanan',
            ];
        }

        if ((int) ($order->discount_amount ?? 0) > 0) {
            $itemDetails[] = [
                'id' => 'VOUCHER-' . ($order->voucher_code ?: 'DISKON'),
                'price' => -(int) $order->discount_amount,
                'quantity' => 1,
                'name' => 'Diskon Voucher',
            ];
        }

        $itemTotal = collect($itemDetails)->sum(
            fn ($item) => $item['price'] * $item['quantity']
        );

        if ($itemTotal !== (int) round((float) $order->grand_total)) {
            throw new \RuntimeException('Total item pembayaran tidak sama dengan total pesanan.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->invoice_number,
                'gross_amount' => (int) round((float) $order->grand_total),
            ],
            'enabled_payments' => $enabledPayments,
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email' => $order->user->email,
                'phone' => $order->recipient_phone,
                'billing_address' => [
                    'first_name' => $order->recipient_name,
                    'phone' => $order->recipient_phone,
                    'address' => $order->shipping_address,
                    'city' => $order->shipping_city,
                    'postal_code' => $order->shipping_postal_code,
                    'country_code' => 'IDN',
                ],
            ],
            'item_details' => $itemDetails,
            'callbacks' => [
                'finish' => route('orders.pay', $order),
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post($apiUrl . '/snap/v1/transactions', $payload);

        if (!$response->successful()) {
            throw new \RuntimeException('Midtrans error: ' . $response->body());
        }

        $data = $response->json();

        if (empty($data['token'])) {
            throw new \RuntimeException('Midtrans tidak mengembalikan Snap Token.');
        }

        $order->update([
            'snap_token' => $data['token'],
            'payment_deeplink' => $data['redirect_url'] ?? null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public function pay(Request $request, Order $order)
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403);

        $order->refresh();

        if ($order->payment_status === 'paid') {
            return redirect()
                ->route('orders.show', $order)
                ->with('status', 'Pembayaran berhasil dikonfirmasi! Pesanan sedang diproses.');
        }

        $redirectStatus = (string) $request->query('transaction_status', '');
        $redirectOrderId = (string) $request->query('order_id', '');
        $redirectStatusCode = (string) $request->query('status_code', '');

        $hasMidtransRedirectSuccess = in_array(
            $redirectStatus,
            ['settlement', 'capture'],
            true
        );

        if (
            !$order->isCod() &&
            ($order->payment_method === 'midtrans' || $hasMidtransRedirectSuccess)
        ) {
            $this->syncWithMidtransApi($order);
            $order->refresh();

            // Fallback untuk lingkungan lokal / sandbox saat Midtrans redirect balik
            // membawa parameter sukses (?order_id=...&status_code=200&transaction_status=settlement)
            if (
                $order->payment_status !== 'paid' &&
                $hasMidtransRedirectSuccess &&
                $redirectOrderId === $order->invoice_number &&
                $redirectStatusCode === '200' &&
                (app()->environment('local') || !config('services.midtrans.is_production'))
            ) {
                $this->applyMidtransTransactionStatus(
                    $order,
                    $redirectStatus,
                    $request->query('fraud_status'),
                    $request->query()
                );
                $order->refresh();
            }

            if ($order->payment_status === 'paid') {
                return redirect()
                    ->route('orders.show', $order)
                    ->with('status', 'Pembayaran berhasil dikonfirmasi! Pesanan sedang diproses.');
            }
        }

        if (
            $order->payment_method === 'midtrans' &&
            empty($order->snap_token) &&
            in_array($order->payment_status, ['unpaid', 'pending', 'failed'], true)
        ) {
            try {
                $this->createSnapToken($order);
                $order->refresh();
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', 'Gagal membuat token pembayaran. Silakan coba lagi.');
            }
        }

        $order->load([
            'shopOrders.shop',
            'shopOrders.items',
        ]);

        $availableChannels = collect(Shop::ALL_PAYMENT_CHANNELS)
            ->reject(fn ($ch) => $ch === 'cod')
            ->values()
            ->all();

        foreach ($order->shopOrders as $shopOrder) {
            if ($shopOrder->shop) {
                $availableChannels = array_values(
                    array_intersect($availableChannels, $shopOrder->shop->enabled_channels ?? [])
                );
            }
        }

        return view('orders.pay', compact('order', 'availableChannels'));
    }

    public function changePaymentMethod(Request $request, Order $order)
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403);

        if ($order->payment_status === 'paid' || $order->isCod()) {
            return back()->with('error', 'Metode pembayaran untuk pesanan ini tidak dapat diubah.');
        }

        if (!in_array($order->payment_status, ['unpaid', 'pending', 'failed'], true)) {
            return back()->with('error', 'Pesanan sudah kedaluwarsa atau dibatalkan.');
        }

        $validated = $request->validate([
            'payment_channel' => ['required', 'in:dana,gopay,ovo,bca,bri,bni,qris,credit_card'],
        ]);

        $order->load('shopOrders.shop');
        $allowed = collect(Shop::ALL_PAYMENT_CHANNELS)->reject(fn ($ch) => $ch === 'cod')->values()->all();

        foreach ($order->shopOrders as $shopOrder) {
            if ($shopOrder->shop) {
                $allowed = array_values(array_intersect($allowed, $shopOrder->shop->enabled_channels ?? []));
            }
        }

        if (!in_array($validated['payment_channel'], $allowed, true)) {
            return back()->with('error', 'Metode pembayaran tersebut tidak didukung oleh toko terkait.');
        }

        $order->update([
            'payment_channel' => $validated['payment_channel'],
            'snap_token' => null,
            'payment_va_number' => null,
            'payment_deeplink' => null,
            'payment_qr_url' => null,
        ]);

        try {
            $this->createSnapToken($order);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('orders.pay', $order)
                ->with('error', 'Metode diubah, namun gagal membuat token pembayaran baru. Silakan coba lagi.');
        }

        return redirect()
            ->route('orders.pay', $order)
            ->with('status', 'Metode pembayaran berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | CEK STATUS PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    public function checkStatus(Order $order)
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403);

        $order->refresh();

        if (
            $order->payment_method === 'midtrans' &&
            !in_array($order->payment_status, ['paid', 'refunded'], true)
        ) {
            $this->syncWithMidtransApi($order);
            $order->refresh();
        }

        return response()->json([
            'payment_status' => $order->payment_status,
            'redirect_url' => route('orders.show', $order),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SINKRONISASI STATUS LANGSUNG DARI MIDTRANS
    |--------------------------------------------------------------------------
    */

    public function syncPaymentStatus(Order $order)
    {
        abort_if(
            (int) $order->user_id !== (int) Auth::id(),
            403
        );

        $order->refresh();

        if (
            $order->payment_method !== 'midtrans' ||
            in_array($order->payment_status, ['paid', 'refunded'], true)
        ) {
            return response()->json([
                'payment_status' => $order->payment_status,
                'redirect_url' => route('orders.show', $order),
            ]);
        }

        $result = $this->syncWithMidtransApi($order);

        if (!$result['ok']) {
            return response()->json([
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return response()->json([
            'payment_status' => $order->payment_status,
            'redirect_url' => route('orders.show', $order),
        ]);
    }

    /**
     * Query Midtrans Status API for the given order and apply the resulting status locally.
     *
     * @return array{ok: bool, status_code: int, message: string|null}
     */
    public function syncWithMidtransApi(Order $order): array
    {
        $order->refresh();

        if (
            $order->isCod() ||
            in_array($order->payment_status, ['paid', 'refunded'], true)
        ) {
            return [
                'ok' => true,
                'status_code' => 200,
                'message' => null,
            ];
        }

        $serverKey = config('services.midtrans.server_key');
        $statusApiUrl = rtrim(
            (string) (
                config('services.midtrans.status_api_url')
                    ?: (config('services.midtrans.is_production')
                        ? 'https://api.midtrans.com/v2'
                        : 'https://api.sandbox.midtrans.com/v2')
            ),
            '/'
        );

        if (blank($serverKey) || blank($statusApiUrl)) {
            return [
                'ok' => false,
                'status_code' => 500,
                'message' => 'Konfigurasi Midtrans untuk pemeriksaan status belum lengkap.',
            ];
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get(
                    $statusApiUrl . '/' .
                    rawurlencode($order->invoice_number) .
                    '/status'
                );
        } catch (ConnectionException $exception) {
            report($exception);

            return [
                'ok' => false,
                'status_code' => 502,
                'message' => 'Tidak dapat terhubung ke API status Midtrans.',
            ];
        }

        if (!$response->successful()) {
            if ($response->status() !== 404) {
                report(new \RuntimeException(
                    'Midtrans status API returned HTTP ' . $response->status()
                ));
            }

            return [
                'ok' => false,
                'status_code' => 502,
                'message' => 'Midtrans belum dapat memberikan status transaksi.',
            ];
        }

        $data = $response->json();
        $transactionStatus = $data['transaction_status'] ?? null;
        $reportedOrderId = $data['order_id'] ?? null;
        $grossAmount = $data['gross_amount'] ?? null;

        if (
            $reportedOrderId !== $order->invoice_number ||
            !is_numeric($grossAmount) ||
            abs((float) $grossAmount - (float) $order->grand_total) > 0.01 ||
            blank($transactionStatus)
        ) {
            report(new \RuntimeException(
                'Midtrans status response did not match the requested order.'
            ));

            return [
                'ok' => false,
                'status_code' => 502,
                'message' => 'Data status transaksi dari Midtrans tidak cocok dengan pesanan.',
            ];
        }

        $this->applyMidtransTransactionStatus(
            $order,
            $transactionStatus,
            $data['fraud_status'] ?? null,
            $data
        );

        $order->refresh();

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | WEBHOOK MIDTRANS
    |--------------------------------------------------------------------------
    */

    public function midtransWebhook(Request $request)
    {
        $serverKey = config('services.midtrans.server_key');

        if (empty($serverKey)) {
            return response()->json([
                'message' => 'Midtrans Server Key belum dikonfigurasi.',
            ], 500);
        }

        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');

        if (
            !$orderId ||
            !$statusCode ||
            !$grossAmount ||
            !$signatureKey
        ) {
            return response()->json([
                'message' => 'Data notifikasi tidak lengkap.',
            ], 400);
        }

        $expectedSignature = hash(
            'sha512',
            $orderId .
            $statusCode .
            $grossAmount .
            $serverKey
        );

        $signatureValid = hash_equals($expectedSignature, $signatureKey);

        $order = Order::where('invoice_number', $orderId)->first();

        $transactionStatus = (string) $request->input('transaction_status', '');
        $transactionId = (string) $request->input('transaction_id', '');
        $idempotencyKey = hash('sha256', implode('|', [
            (string) $orderId,
            $transactionId,
            $transactionStatus,
            (string) $statusCode,
            (string) $grossAmount,
        ]));

        if (!$signatureValid) {
            if (Schema::hasTable('payment_webhook_logs')) {
                PaymentWebhookLog::firstOrCreate(
                    ['idempotency_key' => $idempotencyKey . '-invalid-' . substr(hash('sha256', $signatureKey), 0, 12)],
                    [
                        'order_id' => $order?->id,
                        'invoice_number' => (string) $orderId,
                        'transaction_id' => $transactionId ?: null,
                        'transaction_status' => $transactionStatus ?: 'invalid_signature',
                        'status_code' => (string) $statusCode,
                        'gross_amount' => (string) $grossAmount,
                        'signature_valid' => false,
                        'payload' => $request->all(),
                    ]
                );
            }

            return response()->json([
                'message' => 'Signature tidak valid.',
            ], 403);
        }

        if (!$order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        if (
            abs(
                (float) $grossAmount -
                (float) $order->grand_total
            ) > 0.01
        ) {
            return response()->json([
                'message' => 'Nominal pembayaran tidak sesuai.',
            ], 403);
        }

        $fraudStatus = $request->input('fraud_status');

        if (empty($transactionStatus)) {
            return response()->json([
                'message' => 'Status transaksi tidak ditemukan.',
            ], 400);
        }

        // Idempotensi webhook: notifikasi yang sama tidak diproses dua kali
        $webhookLog = null;
        if (Schema::hasTable('payment_webhook_logs')) {
            $alreadyProcessed = PaymentWebhookLog::where('idempotency_key', $idempotencyKey)
                ->whereNotNull('processed_at')
                ->exists();

            if ($alreadyProcessed) {
                return response()->json([
                    'message' => 'Notifikasi sudah diproses sebelumnya.',
                    'idempotent' => true,
                ]);
            }

            $webhookLog = PaymentWebhookLog::firstOrCreate(
                ['idempotency_key' => $idempotencyKey],
                [
                    'order_id' => $order->id,
                    'invoice_number' => (string) $orderId,
                    'transaction_id' => $transactionId ?: null,
                    'transaction_status' => $transactionStatus,
                    'status_code' => (string) $statusCode,
                    'gross_amount' => (string) $grossAmount,
                    'signature_valid' => true,
                    'payload' => $request->all(),
                ]
            );
        }

        $this->applyMidtransTransactionStatus(
            $order,
            $transactionStatus,
            $fraudStatus,
            $request->all()
        );

        if ($webhookLog && is_null($webhookLog->processed_at)) {
            $webhookLog->update(['processed_at' => now()]);
        }

        return response()->json([
            'message' => 'Notifikasi pembayaran berhasil diproses.',
        ]);
    }

    private function applyMidtransTransactionStatus(
        Order $order,
        string $transactionStatus,
        ?string $fraudStatus,
        ?array $payload = null
    ): void {
        DB::transaction(function () use (
            $order,
            $transactionStatus,
            $fraudStatus,
            $payload
        ): void {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Simpan nomor VA / waktu kedaluwarsa dari Midtrans bila tersedia
            $vaNumber = $payload['va_numbers'][0]['va_number']
                ?? $payload['permata_va_number']
                ?? $payload['payment_code']
                ?? null;

            $expiryUpdate = [];
            if ($vaNumber && blank($lockedOrder->payment_va_number)) {
                $expiryUpdate['payment_va_number'] = $vaNumber;
            }
            if (!empty($payload['expiry_time']) && is_null($lockedOrder->payment_expires_at)) {
                try {
                    $expiryUpdate['payment_expires_at'] = Carbon::parse($payload['expiry_time']);
                } catch (\Throwable) {
                }
            }
            if (!empty($expiryUpdate)) {
                $lockedOrder->update($expiryUpdate);
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                $lockedOrder->update([
                    'payment_status' => 'refunded',
                ]);

                return;
            }

            if (in_array($lockedOrder->payment_status, ['paid', 'refunded'], true)) {
                return;
            }

            $isSuccessful = $transactionStatus === 'settlement' ||
                (
                    $transactionStatus === 'capture' &&
                    (blank($fraudStatus) || $fraudStatus === 'accept')
                );

            if ($isSuccessful) {
                $lockedOrder->update([
                    'payment_status' => 'paid',
                ]);

                $lockedOrder->shopOrders()
                    ->where('status', 'pending_payment')
                    ->update([
                        'status' => 'processing',
                    ]);

                return;
            }

            if ($transactionStatus === 'pending') {
                return;
            }

            if (in_array(
                $transactionStatus,
                ['deny', 'cancel', 'expire', 'failure'],
                true
            )) {
                $lockedOrder->update([
                    'payment_status' => $transactionStatus === 'expire'
                        ? 'expired'
                        : 'cancelled',
                    'snap_token' => null,
                    'payment_deeplink' => null,
                    'payment_va_number' => null,
                    'payment_qr_url' => null,
                ]);

                $this->restoreOrderStockAndCancel($lockedOrder);
            }
        });
    }

    private function restoreOrderStockAndCancel(Order $lockedOrder): void
    {
        if (!is_null($lockedOrder->stock_restored_at)) {
            return;
        }

        $lockedOrder->loadMissing('shopOrders.items');

        foreach ($lockedOrder->shopOrders as $shopOrder) {
            foreach ($shopOrder->items as $item) {
                if ($item->product_variant_id) {
                    ProductVariant::whereKey($item->product_variant_id)
                        ->increment('stock', $item->quantity);
                }

                if ($item->product_id) {
                    Product::whereKey($item->product_id)
                        ->increment('stock', $item->quantity);
                }
            }

            if ($shopOrder->status !== 'cancelled') {
                $shopOrder->update(['status' => 'cancelled']);
            }
        }

        if ($lockedOrder->voucher_id && Schema::hasTable('vouchers')) {
            Voucher::whereKey($lockedOrder->voucher_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }

        $lockedOrder->update([
            'stock_restored_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PEMBATALAN PESANAN BELUM DIBAYAR
    |--------------------------------------------------------------------------
    */

    public function cancelAbandoned(
        Request $request,
        Order $order
    ) {
        abort_if(
            $order->user_id !== Auth::id(),
            403
        );

        if ($order->payment_status === 'paid') {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    'Pesanan yang sudah dibayar tidak dapat dibatalkan melalui halaman ini.'
                );
        }

        if ($order->payment_method === 'cod') {
            return redirect()
                ->route('orders.show', $order)
                ->with(
                    'error',
                    'Pesanan COD tidak dapat dibatalkan melalui halaman pembayaran ini.'
                );
        }

        if (!in_array(
            $order->payment_status,
            ['unpaid', 'pending', 'failed'],
            true
        )) {
            return redirect()
                ->route('orders.pay', $order)
                ->with(
                    'error',
                    'Status pembayaran pesanan tidak memungkinkan pembatalan.'
                );
        }

        return redirect()
            ->route('orders.pay', $order)
            ->with(
                'error',
                'Silakan periksa status transaksi Midtrans sebelum membatalkan pesanan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | METODE PEMBAYARAN YANG TERSEDIA
    |--------------------------------------------------------------------------
    */

    private function resolveAvailableChannels(
        $groupedCarts
    ): array {
        $channels = Shop::ALL_PAYMENT_CHANNELS;

        foreach ($groupedCarts as $items) {
            $shop = $items->first()->product->shop;

            $enabledChannels = $shop->enabled_channels ?? [];

            if (!is_array($enabledChannels)) {
                $enabledChannels = [];
            }

            $channels = array_values(
                array_intersect(
                    $channels,
                    $enabledChannels
                )
            );
        }

        return $channels;
    }
}