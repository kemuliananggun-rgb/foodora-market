<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\ShopOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $complaints = OrderComplaint::with(['order', 'shopOrder.shop'])
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $eligibleShopOrders = ShopOrder::with(['order', 'shop'])
            ->whereHas('order', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->where(function ($sub) {
                        $sub->where('payment_status', 'paid')
                            ->orWhere('payment_method', 'cod');
                    });
            })
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->get();

        return view('complaints.index', compact('complaints', 'eligibleShopOrders'));
    }

    public function store(Request $request, Order $order, ShopOrder $shopOrder): RedirectResponse
    {
        abort_if(
            (int) $order->user_id !== (int) Auth::id()
            || (int) $shopOrder->order_id !== (int) $order->id,
            403,
            'Anda tidak memiliki akses ke pesanan ini.'
        );

        if ($order->payment_method !== 'cod' && $order->payment_status !== 'paid') {
            return back()->with('error', 'Komplain hanya dapat diajukan untuk pesanan yang sudah dibayar atau COD.');
        }

        $validated = $request->validate([
            'type' => ['required', 'in:complaint,return'],
            'reason' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'reason.required' => 'Alasan pengajuan wajib diisi.',
            'description.required' => 'Deskripsi kendala wajib diisi.',
            'photo.image' => 'Bukti foto harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('complaints', 'public');
        }

        OrderComplaint::create([
            'order_id' => $order->id,
            'shop_order_id' => $shopOrder->id,
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'status' => 'open',
        ]);

        return back()->with('status', 'Pengajuan komplain/retur Anda berhasil dikirim.');
    }

    public function storeFromForm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_order_id' => ['required', 'exists:shop_orders,id'],
            'type' => ['required', 'in:complaint,return'],
            'reason' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $shopOrder = ShopOrder::with('order')->findOrFail($validated['shop_order_id']);

        abort_if(
            !$shopOrder->order || (int) $shopOrder->order->user_id !== (int) Auth::id(),
            403
        );

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('complaints', 'public');
        }

        OrderComplaint::create([
            'order_id' => $shopOrder->order_id,
            'shop_order_id' => $shopOrder->id,
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'status' => 'open',
        ]);

        return redirect()
            ->route('complaints.index')
            ->with('status', 'Pengajuan komplain/retur Anda berhasil dikirim.');
    }
}
