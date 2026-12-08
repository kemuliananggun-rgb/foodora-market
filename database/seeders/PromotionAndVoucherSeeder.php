<?php

namespace Database\Seeders;

use App\Models\Courier;
use App\Models\MarketplaceSetting;
use App\Models\Promotion;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PromotionAndVoucherSeeder extends Seeder
{
    public function run(): void
    {
        Promotion::updateOrCreate(
            ['slug' => 'flash-sale-kuliner'],
            [
                'type' => 'flash_sale',
                'badge' => 'FLASH SALE HARI INI',
                'title' => 'Diskon Menu Pilihan Hingga 40%',
                'subtitle' => 'Penawaran terbatas untuk hidangan favorit, minuman segar, dan camilan lokal.',
                'cta_label' => 'Lihat Promo',
                'cta_url' => '#katalog',
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHours(12),
                'is_active' => true,
            ]
        );

        Promotion::updateOrCreate(
            ['slug' => 'gratis-ongkir-foodora'],
            [
                'type' => 'free_shipping',
                'badge' => 'GRATIS ONGKIR',
                'title' => 'Potongan Ongkir Rp15.000',
                'subtitle' => 'Gunakan kode ONGKIRHEMAT saat checkout untuk belanja minimal Rp50.000.',
                'cta_label' => 'Klaim di Keranjang',
                'cta_url' => '/cart',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
            ]
        );

        Voucher::updateOrCreate(
            ['code' => 'FOODORA10'],
            [
                'name' => 'Diskon Pelanggan 10%',
                'description' => 'Potongan 10% hingga Rp20.000 untuk minimal belanja Rp40.000.',
                'type' => 'percent',
                'value' => 10,
                'max_discount' => 20000,
                'min_purchase' => 40000,
                'quota' => 500,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
            ]
        );

        Voucher::updateOrCreate(
            ['code' => 'HEMAT15K'],
            [
                'name' => 'Potongan Langsung Rp15.000',
                'description' => 'Potongan langsung Rp15.000 untuk minimal belanja Rp75.000.',
                'type' => 'fixed',
                'value' => 15000,
                'max_discount' => null,
                'min_purchase' => 75000,
                'quota' => 300,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
            ]
        );

        Voucher::updateOrCreate(
            ['code' => 'ONGKIRHEMAT'],
            [
                'name' => 'Gratis Ongkir Foodora',
                'description' => 'Potongan ongkos kirim hingga Rp15.000 untuk minimal belanja Rp50.000.',
                'type' => 'free_shipping',
                'value' => 15000,
                'max_discount' => null,
                'min_purchase' => 50000,
                'quota' => 1000,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
            ]
        );

        if (Schema::hasTable('couriers')) {
            $couriers = [
                ['name' => 'Kurir Toko', 'code' => 'kurir-toko', 'service_type' => 'Pengantaran Langsung Toko'],
                ['name' => 'JNE Reguler', 'code' => 'jne-reg', 'service_type' => 'Reguler 1-2 Hari'],
                ['name' => 'J&T Express', 'code' => 'jnt-exp', 'service_type' => 'Express'],
                ['name' => 'SiCepat', 'code' => 'sicepat', 'service_type' => 'BEST / Reguler'],
                ['name' => 'GoSend Instant', 'code' => 'gosend', 'service_type' => 'Instan 1-3 Jam'],
            ];

            foreach ($couriers as $c) {
                Courier::firstOrCreate(
                    ['code' => $c['code']],
                    [
                        'name' => $c['name'],
                        'service_type' => $c['service_type'],
                        'is_active' => true,
                    ]
                );
            }
        }

        if (Schema::hasTable('marketplace_settings')) {
            $defaults = [
                'marketplace_name' => 'Foodora Market',
                'support_email' => 'support@foodoramarket.id',
                'maintenance_mode' => '0',
                'default_commission_rate' => '5',
                'midtrans_enabled_methods' => json_encode(['bca', 'gopay', 'dana', 'qris', 'credit_card']),
            ];

            foreach ($defaults as $key => $val) {
                MarketplaceSetting::firstOrCreate(['key' => $key], ['value' => $val]);
            }
        }
    }
}
