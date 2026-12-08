<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoryAndProductSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Kategori Makanan Foodora Market
        |--------------------------------------------------------------------------
        */

        $categories = [
            [
                'name' => 'Makanan Manis',
                'slug' => 'makanan-manis',
                'icon' => '🍰',
            ],
            [
                'name' => 'Makanan Asin',
                'slug' => 'makanan-asin',
                'icon' => '🍟',
            ],
            [
                'name' => 'Makanan Pedas',
                'slug' => 'makanan-pedas',
                'icon' => '🌶️',
            ],
            [
                'name' => 'Makanan Berat',
                'slug' => 'makanan-berat',
                'icon' => '🍛',
            ],
            [
                'name' => 'Camilan & Snack',
                'slug' => 'camilan-snack',
                'icon' => '🍿',
            ],
            [
                'name' => 'Minuman',
                'slug' => 'minuman',
                'icon' => '🥤',
            ],
            [
                'name' => 'Roti & Pastry',
                'slug' => 'roti-pastry',
                'icon' => '🥐',
            ],
            [
                'name' => 'Frozen Food',
                'slug' => 'frozen-food',
                'icon' => '🧊',
            ],
            [
                'name' => 'Makanan Sehat',
                'slug' => 'makanan-sehat',
                'icon' => '🥗',
            ],
            [
                'name' => 'Sembako',
                'slug' => 'sembako',
                'icon' => '🛒',
            ],
            [
                'name' => 'Paket Hemat',
                'slug' => 'paket-hemat',
                'icon' => '🍱',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Menyimpan Kategori
        |--------------------------------------------------------------------------
        |
        | Kategori yang sudah tersedia tidak dibuat ulang.
        | ID kategori lama tetap dipertahankan.
        |
        */

        foreach ($categories as $category) {

            Category::firstOrCreate(
                [
                    'slug' => $category['slug'],
                ],
                [
                    'name' => $category['name'],
                    'icon' => $category['icon'],
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Katalog Produk Asli Seller
        |--------------------------------------------------------------------------
        |
        | Tidak ada produk dummy atau produk contoh.
        |
        | Seluruh produk dibuat langsung oleh seller
        | melalui halaman Tambah Produk.
        |
        | Produk yang sudah tersimpan tidak dihapus
        | ketika seeder dijalankan.
        |
        */
    }
}