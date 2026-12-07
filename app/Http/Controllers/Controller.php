<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    protected function ok(mixed $data = null, int $status = 200, ?string $pesan = null): JsonResponse
    {
        return response()->json(array_filter([
            'pesan' => $pesan,
            'data' => $data,
        ], fn ($v) => $v !== null), $status);
    }

    /** Penghapusan data yang masih dipakai ditolak agar riwayat terjaga (PRD 10.5 butir 6). */
    protected function tolakJikaDipakai(bool $dipakai, string $pesan): ?JsonResponse
    {
        return $dipakai ? response()->json(['pesan' => $pesan], 409) : null;
    }

    protected function cari(Request $request): ?string
    {
        $cari = $request->query('cari');

        return is_string($cari) && $cari !== '' ? $cari : null;
    }
}
