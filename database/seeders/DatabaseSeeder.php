<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder bawaan hanya membuat akun pengguna awal; data usaha diinput sendiri.
     * Untuk data contoh (pengembangan/demo) jalankan: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
        ]);
    }
}
