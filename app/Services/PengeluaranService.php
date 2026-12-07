<?php

namespace App\Services;

use App\Models\BiayaOverhead;
use App\Models\PencatatanBiaya;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan pengeluaran (biaya) lewat input manual, ikon, atau suara.
 */
class PengeluaranService
{
    public function __construct(private AktivitasLogger $logger)
    {
    }

    public function catat(User $user, int $idOverhead, float $jumlah, string $sumber = 'manual', ?string $deskripsi = null, ?string $tanggal = null): PencatatanBiaya
    {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Nominal biaya harus lebih dari 0.']);
        }

        if (! BiayaOverhead::whereKey($idOverhead)->exists()) {
            throw ValidationException::withMessages(['id_overhead' => 'Kategori biaya tidak ditemukan.']);
        }

        $biaya = PencatatanBiaya::create([
            'id_user' => $user->id_user,
            'id_overhead' => $idOverhead,
            'tanggal' => $tanggal ?? now(),
            'jumlah' => round($jumlah, 2),
            'sumber' => $sumber,
            'deskripsi' => $deskripsi,
        ]);

        $this->logger->catat('catat_biaya', $biaya, ['jumlah' => $jumlah, 'sumber' => $sumber], null, $user);

        return $biaya->load('biayaOverhead');
    }
}
