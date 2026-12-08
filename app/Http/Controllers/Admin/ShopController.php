<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\AdminActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $query = Shop::with(['user', 'primaryCategory'])
            ->withCount('products');

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $status = $request->string('status')->toString();

        if ($status === 'active') {
            $query->where('status', 'active')->whereNull('suspended_at');
        } elseif ($status === 'pending') {
            $query->where('status', 'pending')->whereNull('suspended_at');
        } elseif ($status === 'suspended') {
            $query->whereNotNull('suspended_at');
        }

        $totalShops = Shop::count();
        $pendingShops = Shop::where('status', 'pending')->whereNull('suspended_at')->count();
        $activeShops = Shop::where('status', 'active')->whereNull('suspended_at')->count();
        $suspendedShops = Shop::whereNotNull('suspended_at')->count();

        $shops = $query->latest()->paginate(10)->withQueryString();

        $selectedShop = null;
        if ($request->filled('shop_id')) {
            $selectedShop = Shop::with(['user', 'primaryCategory'])
                ->withCount('products')
                ->find($request->integer('shop_id'));
        }
        if (!$selectedShop) {
            $selectedShop = $shops->first();
        }

        return view('admin.shops.index', compact(
            'shops',
            'selectedShop',
            'totalShops',
            'pendingShops',
            'activeShops',
            'suspendedShops'
        ));
    }

    public function approve(Request $request, Shop $shop)
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $shop->loadMissing('user');

        if (
            !$shop->user
            || !$shop->user->hasRole('vendor')
            || !$shop->user->hasVerifiedEmail()
        ) {
            return back()->with(
                'error',
                'Seller harus melakukan verifikasi email terlebih dahulu.'
            );
        }

        if (blank($shop->name) || blank($shop->city)) {
            return back()->with('error', 'Informasi toko belum lengkap.');
        }

        $shop->status = 'active';
        $shop->suspended_at = null;
        $shop->verified_at = $shop->verified_at ?? now();
        if ($request->filled('verification_note')) {
            $shop->verification_note = $request->string('verification_note')->toString();
        }
        $shop->save();

        AdminActivityLogger::log(
            'shop_approved',
            "Menyetujui dan mengaktifkan toko {$shop->name}",
            $shop
        );

        return back()->with('success', 'Toko ' . $shop->name . ' berhasil disetujui dan diaktifkan.');
    }

    public function deactivate(Request $request, Shop $shop)
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $shop->status = 'pending';
        $shop->suspended_at = now();
        if ($request->filled('verification_note')) {
            $shop->verification_note = $request->string('verification_note')->toString();
        }
        $shop->save();

        AdminActivityLogger::log(
            'shop_rejected_or_suspended',
            "Menolak atau menonaktifkan toko {$shop->name}",
            $shop,
            ['note' => $request->input('verification_note')]
        );

        return back()->with('success', 'Toko ' . $shop->name . ' berhasil ditolak / dinonaktifkan.');
    }
}
