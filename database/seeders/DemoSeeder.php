<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh acak untuk pengembangan/demo. TIDAK dijalankan oleh `db:seed` biasa.
 * Jalankan di database kosong atau uji: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder transaksi, biaya, dan log butuh pengguna; buat akun awal bila belum ada.
        if (! User::exists()) {
            $this->call(UserSeeder::class);
        }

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
