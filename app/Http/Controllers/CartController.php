<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cartItems = Cart::with([
            'product.shop',
            'product.category',
            'variant',
        ])
            ->where('user_id', Auth::id())
            ->get();

        $groupedCarts = $cartItems->groupBy(function ($item) {
            return $item->product->shop->id;
        });

        $totalPrice = $cartItems->sum(function ($item) {
            return $item->unit_price * $item->quantity;
        });

        $estimatedShipping = 0;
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

                if ($candidate && $candidate->isAvailableFor((int) $totalPrice)) {
                    $appliedVoucher = $candidate;
                    $discountAmount = $candidate->calculateDiscount((int) $totalPrice, 0);
                } else {
                    session()->forget('cart_voucher_code');
                }
            }
        }

        return view('cart.index', compact(
            'groupedCarts',
            'totalPrice',
            'cartItems',
            'estimatedShipping',
            'availableVouchers',
            'appliedVoucher',
            'discountAmount'
        ));
    }

    public function applyVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
        ], [
            'voucher_code.required' => 'Masukkan atau pilih kode voucher terlebih dahulu.',
        ]);

        $code = strtoupper(trim($validated['voucher_code']));

        $voucher = Voucher::active()
            ->where('code', $code)
            ->first();

        if (!$voucher) {
            return back()->with('error', 'Kode voucher tidak ditemukan atau sudah tidak berlaku.');
        }

        $cartItems = Cart::with(['product', 'variant'])
            ->where('user_id', Auth::id())
            ->get();

        $subtotal = (int) $cartItems->sum(fn ($item) => $item->unit_price * $item->quantity);

        if (!$voucher->isAvailableFor($subtotal)) {
            return back()->with(
                'error',
                'Minimal belanja untuk voucher ' . $voucher->code . ' adalah Rp' . number_format($voucher->min_purchase, 0, ',', '.') . '.'
            );
        }

        session(['cart_voucher_code' => $voucher->code]);

        return back()->with('success', 'Voucher ' . $voucher->code . ' berhasil dipasang.');
    }

    public function removeVoucher(): RedirectResponse
    {
        session()->forget('cart_voucher_code');

        return back()->with('success', 'Voucher dihapus dari keranjang.');
    }

    public function store(
        Request $request,
        Product $product
    ): RedirectResponse {
        $product->loadMissing('shop');

        if (
            !$product->is_active
            || !$product->shop
            || $product->shop->status !== 'active'
        ) {
            return back()->with(
                'error',
                'Menu makanan ini sedang tidak tersedia.'
            );
        }

        if (
            Auth::user()->shop
            && Auth::user()->shop->id === $product->shop_id
        ) {
            return back()->with(
                'error',
                'Kamu tidak dapat membeli makanan dari tokomu sendiri.'
            );
        }

        $hasVariants = $product->variants()->exists();

        $validated = $request->validate([
            'product_variant_id' => [
                $hasVariants ? 'required' : 'nullable',
                'exists:product_variants,id',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ], [
            'product_variant_id.required' =>
                'Silakan pilih varian atau ukuran makanan terlebih dahulu.',
            'quantity.min' =>
                'Jumlah makanan minimal 1.',
        ]);

        $variant = !empty($validated['product_variant_id'])
            ? ProductVariant::where('product_id', $product->id)
                ->findOrFail($validated['product_variant_id'])
            : null;

        $availableStock = $variant
            ? $variant->stock
            : $product->stock;

        if ($availableStock <= 0) {
            return back()->with(
                'error',
                'Maaf, stok makanan sedang habis.'
            );
        }

        if ($availableStock < $validated['quantity']) {
            return back()->with(
                'error',
                'Jumlah makanan melebihi stok yang tersedia.'
            );
        }

        $isBuyNow = $request->boolean('buy_now');

        $cart = Cart::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        if ($cart) {
            // Jika klik "Beli sekarang", set jumlah persis sesuai pilihan (bukan ditambah-tambah)
            $newQty = $isBuyNow
                ? (int) $validated['quantity']
                : ($cart->quantity + (int) $validated['quantity']);

            if ($newQty > $availableStock) {
                return back()->with(
                    'error',
                    'Jumlah makanan di keranjang melebihi stok tersedia.'
                );
            }

            $cart->update([
                'quantity' => $newQty,
            ]);
        } else {
            Cart::create([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => (int) $validated['quantity'],
            ]);
        }

        if ($isBuyNow) {
            return redirect()
                ->route('checkout.index')
                ->with(
                    'success',
                    'Produk siap dibayar. Silakan selesaikan checkout.'
                );
        }

        return redirect()
            ->route('cart.index')
            ->with(
                'success',
                'Makanan berhasil ditambahkan ke keranjang!'
            );
    }

    public function update(
        Request $request,
        Cart $cart
    ): RedirectResponse {
        abort_if(
            (int) $cart->user_id !== (int) Auth::id(),
            403
        );

        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:' . $cart->available_stock,
            ],
        ], [
            'quantity.max' =>
                'Jumlah makanan melebihi stok yang tersedia.',
        ]);

        $cart->update([
            'quantity' => $validated['quantity'],
        ]);

        return back()->with(
            'success',
            'Jumlah makanan berhasil diperbarui.'
        );
    }

    public function destroy(Cart $cart): RedirectResponse
    {
        abort_if(
            (int) $cart->user_id !== (int) Auth::id(),
            403
        );

        $cart->delete();

        return back()->with(
            'success',
            'Makanan berhasil dihapus dari keranjang.'
        );
    }

    public function checkout(): View|RedirectResponse
    {
        $cartItems = Cart::with([
            'product.shop',
            'variant',
        ])
            ->where('user_id', Auth::id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with(
                    'error',
                    'Keranjang makananmu masih kosong.'
                );
        }

        foreach ($cartItems as $item) {
            if (
                !$item->product->is_active
                || $item->product->shop->status !== 'active'
                || $item->quantity > $item->available_stock
            ) {
                return redirect()
                    ->route('cart.index')
                    ->with(
                        'error',
                        'Terdapat makanan yang sudah tidak tersedia. Silakan perbarui keranjang.'
                    );
            }
        }

        $groupedCarts = $cartItems->groupBy(function ($item) {
            return $item->product->shop->id;
        });

        $subtotal = $cartItems->sum(
            fn ($item) => $item->unit_price * $item->quantity
        );

        $totalShipping = 0;

        $grandTotal = $subtotal;

        $addresses = Auth::user()->addresses;

        return view('cart.checkout', compact(
            'groupedCarts',
            'subtotal',
            'totalShipping',
            'grandTotal',
            'addresses'
        ));
    }
}