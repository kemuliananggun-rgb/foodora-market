<?php

namespace Database\Seeders;

use App\Models\Promotion;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $startsAt = now()->subMinute();
        $endsAt = now()->addYear()->endOfYear();

        $vouchers = [
            [
                'code' => 'FOODORA10K',
                'name' => 'Potongan Belanja Rp10.000',
                'description' => 'Potongan Rp10.000 untuk minimum belanja Rp30.000.',
                'type' => 'fixed',
                'value' => 10000,
                'max_discount' => null,
                'min_purchase' => 30000,
                'quota' => 100,
            ],
            [
                'code' => 'HEMAT15',
                'name' => 'Diskon Spesial 15%',
                'description' => 'Diskon 15% hingga Rp20.000 untuk minimum belanja Rp50.000.',
                'type' => 'percent',
                'value' => 15,
                'max_discount' => 20000,
                'min_purchase' => 50000,
                'quota' => 100,
            ],
            [
                'code' => 'JAJAN25K',
                'name' => 'Traktiran Jajan Rp25.000',
                'description' => 'Potongan Rp25.000 untuk minimum belanja Rp100.000.',
                'type' => 'fixed',
                'value' => 25000,
                'max_discount' => null,
                'min_purchase' => 100000,
                'quota' => 50,
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::updateOrCreate(
                ['code' => $voucher['code']],
                array_merge($voucher, [
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'is_active' => true,
                ])
            );
        }

        $flashSales = [
            [
                'slug' => 'flash-sale-kuliner-harian',
                'badge' => 'FLASH SALE HARIAN',
                'title' => 'Flash Sale Kuliner Harian',
                'subtitle' => 'Jelajahi penawaran kuliner pilihan yang tersedia hari ini.',
            ],
            [
                'slug' => 'promo-jam-makan-siang',
                'badge' => 'PROMO MAKAN SIANG',
                'title' => 'Promo Jam Makan Siang',
                'subtitle' => 'Temukan pilihan menu untuk menemani waktu makan siangmu.',
            ],
            [
                'slug' => 'super-deal-akhir-pekan',
                'badge' => 'SUPER DEAL',
                'title' => 'Super Deal Akhir Pekan',
                'subtitle' => 'Lihat penawaran akhir pekan dari katalog Foodora Market.',
            ],
        ];

        foreach ($flashSales as $flashSale) {
            Promotion::updateOrCreate(
                ['slug' => $flashSale['slug']],
                array_merge($flashSale, [
                    'type' => 'flash_sale',
                    'cta_label' => 'Belanja Sekarang',
                    'cta_url' => '#katalog',
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'is_active' => true,
                ])
            );
        }
    }
}
