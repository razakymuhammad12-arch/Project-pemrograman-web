<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CampusLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Selasar Gedung A (Rektorat)',
                'description' => 'Area terang dan ramai dekat pos satpam utama.',
                'is_active' => true,
            ],
            [
                'name' => 'Lobby Perpustakaan Itenas',
                'description' => 'Area duduk depan pintu masuk perpustakaan.',
                'is_active' => true,
            ],
            [
                'name' => 'Area Kantin Utama Itenas',
                'description' => 'Meja area tengah kantin kampus.',
                'is_active' => true,
            ],
            [
                'name' => 'Gazebo Taman Tengah Kampus',
                'description' => 'Area terbuka di sekitar taman utama.',
                'is_active' => true,
            ],
        ];

        foreach ($locations as $location) {
            DB::table('campus_locations')->updateOrInsert(
                ['name' => $location['name']],
                $location
            );
        }
    }
}