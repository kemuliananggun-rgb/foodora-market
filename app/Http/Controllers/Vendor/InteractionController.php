<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\OrderComplaint;
use App\Models\Review;
use App\Models\Shop;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class InteractionController extends Controller
{
    private function getSellerShop(): Shop
    {
        $shop = Auth::user()?->shop;
        abort_unless($shop, 403, 'Akun Anda belum memiliki toko.');

        return $shop;
    }

    private function ensureInteractionColumns(): void
    {
        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                if (!Schema::hasColumn('reviews', 'seller_reply')) {
                    $table->text('seller_reply')->nullable();
                }
                if (!Schema::hasColumn('reviews', 'seller_replied_at')) {
                    $table->timestamp('seller_replied_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('order_complaints')) {
            Schema::table('order_complaints', function (Blueprint $table) {
                if (!Schema::hasColumn('order_complaints', 'seller_note')) {
                    $table->text('seller_note')->nullable();
                }
                if (!Schema::hasColumn('order_complaints', 'seller_responded_at')) {
                    $table->timestamp('seller_responded_at')->nullable();
                }
            });
        }
    }

    public function index(Request $request)
    {
        $this->ensureInteractionColumns();
        $shop = $this->getSellerShop();
        $tab = $request->input('tab', 'reviews');

        $reviews = Schema::hasTable('reviews')
            ? Review::with(['user', 'product', 'orderItem'])
                ->whereHas('product', fn ($q) => $q->where('shop_id', $shop->id))
                ->latest()
                ->paginate(10, ['*'], 'review_page')
                ->withQueryString()
            : collect();

        $complaints = Schema::hasTable('order_complaints')
            ? OrderComplaint::with(['order', 'shopOrder.items', 'user'])
                ->whereHas('shopOrder', fn ($q) => $q->where('shop_id', $shop->id))
                ->latest()
                ->paginate(10, ['*'], 'complaint_page')
                ->withQueryString()
            : collect();

        $averageRating = Schema::hasTable('reviews')
            ? round((float) Review::whereHas('product', fn ($q) => $q->where('shop_id', $shop->id))->avg('rating'), 1)
            : 0.0;

        $unrepliedCount = Schema::hasTable('reviews')
            ? Review::whereHas('product', fn ($q) => $q->where('shop_id', $shop->id))
                ->whereNull('seller_reply')
                ->count()
            : 0;

        $openComplaintsCount = Schema::hasTable('order_complaints')
            ? OrderComplaint::whereHas('shopOrder', fn ($q) => $q->where('shop_id', $shop->id))
                ->whereIn('status', ['open', 'reviewing'])
                ->count()
            : 0;

        return view('vendor.interactions.index', compact(
            'shop',
            'tab',
            'reviews',
            'complaints',
            'averageRating',
            'unrepliedCount',
            'openComplaintsCount'
        ));
    }

    public function replyReview(Request $request, Review $review)
    {
        $this->ensureInteractionColumns();
        $shop = $this->getSellerShop();
        $review->loadMissing('product');

        abort_unless((int) $review->product?->shop_id === (int) $shop->id, 403);

        $validated = $request->validate([
            'seller_reply' => ['required', 'string', 'max:500'],
        ]);

        $review->forceFill([
            'seller_reply' => $validated['seller_reply'],
            'seller_replied_at' => now(),
        ])->save();

        return back()->with('success', 'Balasan ulasan pembeli berhasil disimpan.');
    }

    public function respondComplaint(Request $request, OrderComplaint $complaint)
    {
        $this->ensureInteractionColumns();
        $shop = $this->getSellerShop();
        $complaint->loadMissing('shopOrder');

        abort_unless((int) $complaint->shopOrder?->shop_id === (int) $shop->id, 403);

        if (in_array($complaint->status, ['resolved', 'rejected'], true)) {
            return back()->with('error', 'Kasus komplain ini sudah selesai ditutup oleh Admin.');
        }

        $validated = $request->validate([
            'seller_note' => ['required', 'string', 'max:500'],
        ]);

        $updateData = [
            'seller_note' => $validated['seller_note'],
            'seller_responded_at' => now(),
        ];

        if ($complaint->status === 'open') {
            $updateData['status'] = 'reviewing';
        }

        $complaint->forceFill($updateData)->save();

        return back()->with('success', 'Tanggapan penjual berhasil dikirim ke pembeli dan Admin.');
    }
}