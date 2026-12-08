<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\ShopOrder;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    private function getShop()
    {
        $shop = Auth::user()?->shop;
        abort_unless($shop, 403, 'Akun kamu belum memiliki toko.');

        return $shop;
    }

    public function index(Request $request)
    {
        $shop = $this->getShop();
        $tab = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $query = ShopOrder::with(['order.user', 'items.product'])
            ->where('shop_id', $shop->id);

        if ($tab === 'pending_payment') {
            $query->where('status', 'pending_payment')
                ->whereHas('order', function ($q) {
                    $q->where('payment_method', '!=', 'cod')
                        ->whereIn('payment_status', ['unpaid', 'pending', 'failed']);
                });
        } else {
            // Pesanan baru muncul untuk diproses/dikirim setelah pembayaran terverifikasi atau COD
            $query->whereHas('order', function ($q) {
                $q->where('payment_status', 'paid')
                    ->orWhere('payment_method', 'cod');
            });

            if ($tab === 'processing') {
                $query->where('status', 'processing');
            } elseif ($tab === 'shipped') {
                $query->where('status', 'shipped');
            } elseif (in_array($tab, ['delivered', 'completed'], true)) {
                $query->whereIn('status', ['delivered', 'completed']);
            } elseif ($tab === 'cancelled') {
                $query->where('status', 'cancelled');
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sub_invoice', 'like', "%{$search}%")
                    ->orWhere('tracking_number', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($o) use ($search) {
                        $o->where('invoice_number', 'like', "%{$search}%")
                            ->orWhere('recipient_name', 'like', "%{$search}%");
                    });
            });
        }

        $shopOrders = $query->latest()->paginate(10)->withQueryString();

        $couriers = Schema::hasTable('couriers')
            ? Courier::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('vendor.orders.index', compact('shop', 'shopOrders', 'tab', 'couriers'));
    }

    public function show(ShopOrder $shopOrder)
    {
        $shop = $this->getShop();
        abort_if((int) $shopOrder->shop_id !== (int) $shop->id, 403);

        $shopOrder->load(['order.user', 'items.product', 'complaints']);

        $couriers = Schema::hasTable('couriers')
            ? Courier::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('vendor.orders.show', compact('shop', 'shopOrder', 'couriers'));
    }

    public function ship(Request $request, ShopOrder $shopOrder)
    {
        $shop = $this->getShop();
        abort_if((int) $shopOrder->shop_id !== (int) $shop->id, 403);

        $shopOrder->loadMissing('order');

        if (!$shopOrder->order || (!$shopOrder->order->isPaid() && !$shopOrder->order->isCod())) {
            return back()->with('error', 'Pesanan belum terverifikasi lunas oleh Midtrans dan belum dapat dikirim.');
        }

        if (!in_array($shopOrder->status, ['processing', 'pending'], true)) {
            return back()->with('error', 'Status pesanan tidak memungkinkan pengiriman.');
        }

        $request->validate([
            'tracking_number' => 'required|string|max:255',
            'courier' => 'nullable|string|max:100',
        ]);

        $shopOrder->update([
            'status' => 'shipped',
            'courier' => $request->input('courier', 'Kurir Toko'),
            'tracking_number' => $request->tracking_number,
        ]);

        return back()->with('status', 'Pesanan berhasil dikirim dan nomor resi telah diperbarui!');
    }

    public function updateStatus(Request $request, ShopOrder $order)
    {
        $shop = $this->getShop();
        abort_if((int) $order->shop_id !== (int) $shop->id, 403);

        $order->loadMissing('order');

        if (!$order->order || (!$order->order->isPaid() && !$order->order->isCod())) {
            return back()->with('error', 'Pembayaran pesanan belum terverifikasi Midtrans.');
        }

        $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,completed,cancelled',
        ]);

        $order->update([
            'status' => $request->status,
        ]);

        if (in_array($request->status, ['delivered', 'completed'], true)) {
            app(CommissionService::class)->settleShopOrder($order);
        }

        return back()->with('status', 'Status pesanan berhasil diperbarui!');
    }
}
