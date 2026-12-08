<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Courier;
use App\Models\Shop;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ShopSettingController extends Controller
{
    private function getSellerShop(): Shop
    {
        $shop = Auth::user()?->shop;
        abort_unless($shop, 403, 'Akun Anda belum memiliki toko.');

        return $shop;
    }

    private function ensureShopColumns(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                if (!Schema::hasColumn('shops', 'opening_hours')) {
                    $table->string('opening_hours', 120)->nullable();
                }
                if (!Schema::hasColumn('shops', 'shipping_services')) {
                    $table->json('shipping_services')->nullable();
                }
                if (!Schema::hasColumn('shops', 'payment_methods')) {
                    $table->json('payment_methods')->nullable();
                }
                if (!Schema::hasColumn('shops', 'is_open')) {
                    $table->boolean('is_open')->default(true);
                }
                if (!Schema::hasColumn('shops', 'bank_name')) {
                    $table->string('bank_name', 80)->nullable();
                }
                if (!Schema::hasColumn('shops', 'account_number')) {
                    $table->string('account_number', 50)->nullable();
                }
                if (!Schema::hasColumn('shops', 'account_holder')) {
                    $table->string('account_holder', 120)->nullable();
                }
            });
        }
    }

    public function edit()
    {
        $this->ensureShopColumns();
        $shop = $this->getSellerShop();

        $dbCouriers = Schema::hasTable('couriers')
            ? Courier::where('is_active', true)->orderBy('name')->get()
            : collect();

        $availableCouriers = $dbCouriers->isNotEmpty()
            ? $dbCouriers
            : collect([
                (object) ['code' => 'jne', 'name' => 'JNE Express'],
                (object) ['code' => 'jnt', 'name' => 'J&T Express'],
                (object) ['code' => 'sicepat', 'name' => 'SiCepat'],
                (object) ['code' => 'anteraja', 'name' => 'AnterAja'],
                (object) ['code' => 'instant', 'name' => 'Kurir Instan / Lokal'],
            ]);

        $selectedServices = is_array($shop->shipping_services)
            ? $shop->shipping_services
            : (json_decode((string) $shop->shipping_services, true) ?: []);

        return view('vendor.settings.index', compact('shop', 'availableCouriers', 'selectedServices'));
    }

    public function update(Request $request)
    {
        $this->ensureShopColumns();
        $shop = $this->getSellerShop();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'is_open' => ['nullable', 'boolean'],
            'shipping_services' => ['nullable', 'array'],
            'shipping_services.*' => ['string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $shop->description,
        ];

        if (Schema::hasColumn('shops', 'city')) {
            $updateData['city'] = $validated['city'] ?? $shop->city;
        }
        if (Schema::hasColumn('shops', 'opening_hours')) {
            $updateData['opening_hours'] = $validated['opening_hours'] ?? null;
        }
        if (Schema::hasColumn('shops', 'is_open')) {
            $updateData['is_open'] = $request->boolean('is_open');
        }
        if (Schema::hasColumn('shops', 'shipping_services')) {
            $updateData['shipping_services'] = array_values($validated['shipping_services'] ?? []);
        }

        if ($request->hasFile('logo')) {
            $logoCol = Schema::hasColumn('shops', 'logo') ? 'logo' : (Schema::hasColumn('shops', 'logo_path') ? 'logo_path' : null);
            if ($logoCol) {
                if ($shop->{$logoCol} && Storage::disk('public')->exists($shop->{$logoCol})) {
                    Storage::disk('public')->delete($shop->{$logoCol});
                }
                $updateData[$logoCol] = $request->file('logo')->store('shops', 'public');
            }
        }

        $shop->forceFill($updateData)->save();

        return back()->with('success', 'Pengaturan toko berhasil diperbarui.');
    }

    public function editPayment()
    {
        $this->ensureShopColumns();
        $shop = $this->getSellerShop();

        $availableMethods = [
            [
                'code' => 'bank_transfer',
                'name' => 'Transfer Bank / Virtual Account',
                'desc' => 'BCA, BRI, BNI, Mandiri, dan bank nasional lainnya.',
            ],
            [
                'code' => 'ewallet',
                'name' => 'E-Wallet',
                'desc' => 'DANA, GoPay, OVO, dan ShopeePay.',
            ],
            [
                'code' => 'qris',
                'name' => 'QRIS',
                'desc' => 'Pembayaran instan scan QR dari semua aplikasi bank & e-wallet.',
            ],
            [
                'code' => 'cod',
                'name' => 'COD (Bayar di Tempat)',
                'desc' => 'Pembeli membayar tunai langsung ke kurir saat pesanan tiba.',
            ],
        ];

        $rawMethods = $shop->payment_methods;
        $selectedMethods = is_array($rawMethods)
            ? $rawMethods
            : (json_decode((string) $rawMethods, true) ?: ['bank_transfer', 'ewallet', 'qris', 'cod']);

        return view('vendor.payment-settings', compact('shop', 'availableMethods', 'selectedMethods'));
    }

    public function updatePayment(Request $request)
    {
        $this->ensureShopColumns();
        $shop = $this->getSellerShop();

        $validated = $request->validate([
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['string', 'in:bank_transfer,ewallet,qris,cod'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'account_holder' => ['nullable', 'string', 'max:120'],
        ], [
            'payment_methods.required' => 'Pilih minimal satu metode pembayaran yang diterima toko.',
            'payment_methods.min' => 'Pilih minimal satu metode pembayaran yang diterima toko.',
        ]);

        $updateData = [
            'payment_methods' => array_values($validated['payment_methods']),
        ];

        if (filled($validated['bank_name'] ?? null)) {
            $updateData['bank_name'] = $validated['bank_name'];
        }
        if (filled($validated['account_number'] ?? null)) {
            $updateData['account_number'] = $validated['account_number'];
        }
        if (filled($validated['account_holder'] ?? null)) {
            $updateData['account_holder'] = $validated['account_holder'];
        }

        $shop->forceFill($updateData)->save();

        return back()->with('success', 'Metode pembayaran & rekening toko berhasil disimpan.');
    }
}