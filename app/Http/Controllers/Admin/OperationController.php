<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MarketplaceSetting;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\PayoutRequest;
use App\Models\Promotion;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\Voucher;
use App\Services\AdminActivityLogger;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OperationController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
    }

    private function ensureCommissionColumns(): void
    {
        if (Schema::hasTable('categories') && !Schema::hasColumn('categories', 'commission_rate')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->decimal('commission_rate', 5, 2)->nullable();
            });
        }

        if (Schema::hasTable('shop_orders')) {
            Schema::table('shop_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('shop_orders', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_amount')) {
                    $table->unsignedBigInteger('commission_amount')->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_settled_at')) {
                    $table->timestamp('commission_settled_at')->nullable();
                }
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KOMISI
    |--------------------------------------------------------------------------
    */

    public function commissions(Request $request)
    {
        $this->authorizeAdmin();
        $this->ensureCommissionColumns();

        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('status', '');

        $monthCommission = 0;
        $totalCommission = 0;
        $settledOrdersCount = 0;

        if (Schema::hasColumn('shop_orders', 'commission_settled_at') && Schema::hasColumn('shop_orders', 'commission_amount')) {
            $monthCommission = (int) ShopOrder::whereNotNull('commission_settled_at')
                ->whereBetween('commission_settled_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->sum('commission_amount');

            $totalCommission = (int) ShopOrder::whereNotNull('commission_settled_at')->sum('commission_amount');
            $settledOrdersCount = ShopOrder::whereNotNull('commission_settled_at')->count();
        }

        $defaultRate = Schema::hasTable('marketplace_settings')
            ? (float) MarketplaceSetting::getValue('default_commission_rate', 5)
            : 5.0;

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($filter === 'custom' && Schema::hasColumn('categories', 'commission_rate'), fn ($q) => $q->whereNotNull('commission_rate'))
            ->when($filter === 'default' && Schema::hasColumn('categories', 'commission_rate'), fn ($q) => $q->whereNull('commission_rate'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.commissions.index', compact(
            'monthCommission',
            'totalCommission',
            'settledOrdersCount',
            'defaultRate',
            'categories'
        ));
    }

    public function updateDefaultCommission(Request $request)
    {
        $this->authorizeAdmin();
        $this->ensureCommissionColumns();

        $validated = $request->validate([
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
        ]);

        MarketplaceSetting::setValue('default_commission_rate', (string) $validated['default_commission_rate']);

        try {
            AdminActivityLogger::log(
                'default_commission_updated',
                "Mengubah tarif komisi default menjadi {$validated['default_commission_rate']}%",
                null,
                $validated
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Tarif komisi default berhasil diperbarui.');
    }

    public function updateCategoryCommission(Request $request, Category $category)
    {
        $this->authorizeAdmin();
        $this->ensureCommissionColumns();

        $validated = $request->validate([
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $commissionRate = ($request->input('commission_rate') !== null && $request->input('commission_rate') !== '')
            ? (float) $validated['commission_rate']
            : null;

        DB::table('categories')->where('id', $category->id)->update([
            'commission_rate' => $commissionRate,
            'updated_at' => now(),
        ]);

        $rateLabel = is_null($commissionRate) ? 'Default' : $commissionRate . '%';

        try {
            AdminActivityLogger::log(
                'category_commission_updated',
                "Mengubah komisi kategori {$category->name} menjadi {$rateLabel}",
                $category,
                ['commission_rate' => $commissionRate]
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Komisi kategori {$category->name} berhasil diperbarui menjadi {$rateLabel}.");
    }

    /*
    |--------------------------------------------------------------------------
    | PENCAIRAN DANA
    |--------------------------------------------------------------------------
    */

    public function payouts(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $rows = PayoutRequest::with(['shop', 'user', 'processor'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%")
                        ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.payouts.index', compact('rows'));
    }

    public function approvePayout(Request $request, PayoutRequest $payout)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($payout, $validated): void {
                $locked = PayoutRequest::whereKey($payout->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \RuntimeException('Pengajuan pencairan ini sudah diproses sebelumnya.');
                }

                $shop = Shop::whereKey($locked->shop_id)->lockForUpdate()->firstOrFail();

                if ((int) $shop->balance < (int) $locked->amount) {
                    throw new \RuntimeException('Saldo seller tidak mencukupi untuk nominal pencairan ini.');
                }

                $shop->decrement('balance', $locked->amount);

                $locked->update([
                    'status' => 'approved',
                    'admin_note' => $validated['admin_note'] ?? null,
                    'processed_by' => Auth::id(),
                    'processed_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            AdminActivityLogger::log(
                'payout_approved',
                "Menyetujui pencairan dana Rp" . number_format($payout->amount, 0, ',', '.') . " untuk toko " . ($payout->shop?->name ?? '-'),
                $payout
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Pengajuan pencairan dana berhasil disetujui.');
    }

    public function rejectPayout(Request $request, PayoutRequest $payout)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($payout, $validated): void {
                $locked = PayoutRequest::whereKey($payout->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw new \RuntimeException('Pengajuan pencairan ini sudah diproses sebelumnya.');
                }

                $locked->update([
                    'status' => 'rejected',
                    'admin_note' => filled($validated['admin_note'] ?? null)
                        ? $validated['admin_note']
                        : 'Ditolak oleh administrator',
                    'processed_by' => Auth::id(),
                    'processed_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        try {
            AdminActivityLogger::log(
                'payout_rejected',
                "Menolak pencairan dana Rp" . number_format($payout->amount, 0, ',', '.') . " untuk toko " . ($payout->shop?->name ?? '-'),
                $payout
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Pengajuan pencairan dana ditolak.');
    }

    /*
    |--------------------------------------------------------------------------
    | RETUR & PENGADUAN
    |--------------------------------------------------------------------------
    */

    public function complaints(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $rows = OrderComplaint::with(['order', 'shopOrder.shop', 'user', 'handler'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($o) => $o->where('invoice_number', 'like', "%{$search}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['open', 'reviewing', 'resolved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $selected = null;
        if ($request->filled('complaint_id')) {
            $selected = OrderComplaint::with(['order', 'shopOrder.shop', 'shopOrder.items', 'user'])->find($request->integer('complaint_id'));
        }
        if (!$selected) {
            $selected = $rows->first();
        }

        return view('admin.complaints.index', compact('rows', 'selected'));
    }

    public function refundComplaint(Request $request, OrderComplaint $complaint)
    {
        $this->authorizeAdmin();

        if (in_array($complaint->status, ['resolved', 'rejected'], true)) {
            return back()->with('error', 'Kasus komplain/retur ini sudah selesai diproses.');
        }

        $complaint->loadMissing(['order', 'shopOrder']);
        $maxRefund = (int) (($complaint->shopOrder?->subtotal ?? 0) + ($complaint->shopOrder?->shipping_cost ?? 0));

        $validated = $request->validate([
            'refund_amount' => ['nullable', 'integer', 'min:1', 'max:' . max(1, $maxRefund)],
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        $refundAmount = (int) ($validated['refund_amount'] ?? $maxRefund);

        DB::transaction(function () use ($complaint, $refundAmount, $validated): void {
            $locked = OrderComplaint::whereKey($complaint->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'resolved',
                'refunded_amount' => $refundAmount,
                'resolution_note' => $validated['resolution_note'] ?? 'Dana dikembalikan kepada pembeli.',
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);

            if ($locked->shopOrder && $locked->shopOrder->status !== 'cancelled') {
                $locked->shopOrder->update(['status' => 'cancelled']);
            }

            if ($locked->order && $locked->order->payment_status === 'paid') {
                Order::whereKey($locked->order_id)->update(['payment_status' => 'refunded']);
            }
        });

        try {
            AdminActivityLogger::log(
                'complaint_refunded',
                "Menyetujui refund Rp" . number_format($refundAmount, 0, ',', '.') . " untuk kasus #{$complaint->id}",
                $complaint,
                ['refunded_amount' => $refundAmount]
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Refund pembeli berhasil diproses dan kasus diselesaikan.');
    }

    public function rejectComplaint(Request $request, OrderComplaint $complaint)
    {
        $this->authorizeAdmin();

        if (in_array($complaint->status, ['resolved', 'rejected'], true)) {
            return back()->with('error', 'Kasus ini sudah ditutup sebelumnya.');
        }

        $complaint->update([
            'status' => 'rejected',
            'resolution_note' => $request->input('resolution_note', 'Pengajuan ditolak oleh administrator.'),
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

        try {
            AdminActivityLogger::log(
                'complaint_rejected',
                "Menolak pengajuan komplain/retur #{$complaint->id}",
                $complaint
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Pengajuan komplain/retur berhasil ditolak.');
    }

    /*
    |--------------------------------------------------------------------------
    | VOUCHER & FLASH SALE
    |--------------------------------------------------------------------------
    */

    public function promotions(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $vouchers = Voucher::query()
            ->when($search !== '', fn ($q) => $q->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10, ['*'], 'voucher_page')
            ->withQueryString();

        $flashSales = Promotion::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('badge', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(10, ['*'], 'promo_page')
            ->withQueryString();

        return view('admin.promotions.index', compact('vouchers', 'flashSales'));
    }

    public function storeVoucher(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:fixed,percent,free_shipping'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_purchase' => ['required', 'integer', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $voucher = Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'description' => $validated['name'],
            'type' => $validated['type'],
            'value' => $validated['value'],
            'max_discount' => $validated['max_discount'] ?? null,
            'min_purchase' => $validated['min_purchase'],
            'quota' => $validated['quota'] ?? null,
            'starts_at' => now(),
            'ends_at' => $validated['ends_at'] ? Carbon::parse($validated['ends_at']) : now()->addDays(30),
            'is_active' => true,
        ]);

        try {
            AdminActivityLogger::log('voucher_created', "Membuat voucher {$voucher->code}", $voucher);
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Voucher {$voucher->code} berhasil dibuat.");
    }

    public function toggleVoucher(Voucher $voucher)
    {
        $this->authorizeAdmin();

        $voucher->update(['is_active' => !$voucher->is_active]);

        try {
            AdminActivityLogger::log(
                'voucher_toggled',
                ($voucher->is_active ? 'Mengaktifkan voucher ' : 'Menonaktifkan voucher ') . $voucher->code,
                $voucher
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Status voucher {$voucher->code} diperbarui.");
    }

    public function storeFlashSale(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'type' => ['required', 'in:flash_sale,free_shipping'],
            'badge' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $promo = Promotion::create([
            'slug' => Str::slug($validated['title']) . '-' . Str::random(5),
            'type' => $validated['type'],
            'badge' => strtoupper($validated['badge']),
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cta_label' => 'Lihat Promo',
            'cta_url' => '#katalog',
            'starts_at' => now(),
            'ends_at' => $validated['ends_at'] ? Carbon::parse($validated['ends_at']) : now()->addHours(24),
            'is_active' => true,
        ]);

        try {
            AdminActivityLogger::log('flash_sale_created', "Membuat promo {$promo->title}", $promo);
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Promo {$promo->title} berhasil dibuat.");
    }

    public function toggleFlashSale(Promotion $promotion)
    {
        $this->authorizeAdmin();

        $promotion->update(['is_active' => !$promotion->is_active]);

        try {
            AdminActivityLogger::log(
                'flash_sale_toggled',
                ($promotion->is_active ? 'Mengaktifkan promo ' : 'Menonaktifkan promo ') . $promotion->title,
                $promotion
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Status promo {$promotion->title} diperbarui.");
    }
}