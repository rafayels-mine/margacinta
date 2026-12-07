<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * FR-14: riwayat perubahan data penting (siapa, kapan, apa).
 */
class AktivitasLogger
{
    public function catat(string $aktivitas, ?Model $model = null, ?array $perubahan = null, ?string $keterangan = null, ?User $user = null): ?LogAktivitas
    {
        $idUser = $user?->getKey() ?? Auth::id();

        // Kolom id_user wajib; proses sistem tanpa pengguna (seeder/CLI) tidak dicatat.
        if ($idUser === null) {
            return null;
        }

        return LogAktivitas::create([
            'id_user' => $idUser,
            'aktivitas' => $aktivitas,
            'model' => $model ? class_basename($model) : null,
            'model_id' => $model?->getKey(),
            'perubahan' => $perubahan,
            'keterangan' => $keterangan,
        ]);
    }
}
