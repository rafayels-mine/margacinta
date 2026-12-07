<?php

namespace Database\Seeders;

use App\Models\BiayaOverhead;
use App\Models\PencatatanBiaya;
use App\Models\User;
use Illuminate\Database\Seeder;

class PencatatanBiayaSeeder extends Seeder
{
    /**
     * Jalankan seeder pencatatan biaya pengeluaran.
     */
    public function run(): void
    {
        $users = User::all();
        $overheads = BiayaOverhead::all();

        PencatatanBiaya::factory()
            ->count(30)
            ->create([
                'id_user' => $users->random()->id_user,
                'id_overhead' => $overheads->random()->id_overhead,
            ]);
    }
}
