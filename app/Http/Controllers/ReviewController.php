<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order, OrderItem $item)
    {
        $item->loadMissing(['shopOrder.order']);

        $shopOrder = $item->shopOrder;
        $ownerOrder = $shopOrder?->order;

        abort_if(
            !$ownerOrder
            || (int) $ownerOrder->id !== (int) $order->id
            || (int) $ownerOrder->user_id !== (int) Auth::id(),
            403,
            'Kamu tidak memiliki akses untuk mengulas produk ini.'
        );

        if (!in_array($shopOrder->status, ['delivered', 'completed'], true)) {
            return back()->with(
                'error',
                'Kamu hanya dapat memberikan ulasan setelah pesanan diterima.'
            );
        }

        if (
            $ownerOrder->payment_method !== 'cod'
            && $ownerOrder->payment_status !== 'paid'
        ) {
            return back()->with(
                'error',
                'Pembayaran belum berhasil dikonfirmasi.'
            );
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $imagePath = $item->review?->image;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('reviews', 'public');
        }

        Review::updateOrCreate(
            ['order_item_id' => $item->id],
            [
                'user_id' => Auth::id(),
                'product_id' => $item->product_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'image' => $imagePath,
            ]
        );

        return back()->with(
            'status',
            'Terima kasih! Ulasan produk berhasil disimpan.'
        );
    }
}
