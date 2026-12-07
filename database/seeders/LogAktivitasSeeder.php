<?php

namespace Database\Seeders;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\Seeder;

class LogAktivitasSeeder extends Seeder
{
    /**
     * Jalankan seeder riwayat aktivitas pengguna.
     */
    public function run(): void
    {
        $users = User::all();

        LogAktivitas::factory()
            ->count(50)
            ->create([
                'id_user' => $users->random()->id_user,
            ]);
    }
}
