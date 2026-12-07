<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Jalankan seeder pengguna.
     */
    public function run(): void
    {
        User::factory()->pemilik()->create([
            'name' => 'Pemilik UMKM',
            'email' => 'pemilik@desamarga.test',
            'password' => Hash::make('password'),
        ]);

        User::factory()->kasir()->create([
            'name' => 'Kasir Utama',
            'email' => 'kasir@desamarga.test',
            'password' => Hash::make('password'),
        ]);

        User::factory()->karyawanProduksi()->create([
            'name' => 'Karyawan Produksi',
            'email' => 'produksi@desamarga.test',
            'password' => Hash::make('password'),
        ]);
    }
}
