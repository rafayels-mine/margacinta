<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data contoh acak untuk pengembangan/demo. TIDAK dijalankan oleh `db:seed` biasa.
 * Jalankan di database kosong atau uji: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            HppSeeder::class,
            TransaksiSeeder::class,
            PencatatanBiayaSeeder::class,
            RekomendasiSeeder::class,
            LogAktivitasSeeder::class,
        ]);
    }
}
