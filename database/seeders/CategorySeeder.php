<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Elektronik & Aksesoris',
                'slug' => 'elektronik-aksesoris',
                'description' => 'Laptop, mouse, charger, kalkulator teknik, dll.',
                'is_active' => true,
            ],
            [
                'name' => 'Buku & Alat Kuliah',
                'slug' => 'buku-alat-kuliah',
                'description' => 'Buku diktat, modul kuliah, alat gambar teknik, dll.',
                'is_active' => true,
            ],
            [
                'name' => 'Fashion & Perlengkapan',
                'slug' => 'fashion-perlengkapan',
                'description' => 'Jaket himpunan, tas, sepatu, dll.',
                'is_active' => true,
            ],
            [
                'name' => 'Lainnya',
                'slug' => 'lainnya',
                'description' => 'Barang keperluan kampus lainnya.',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
