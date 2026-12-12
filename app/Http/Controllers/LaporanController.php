<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Models\Hpp;
use App\Services\LaporanKeuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function ringkasan(LaporanRequest $request, LaporanKeuanganService $laporan): JsonResponse
    {
        $this->authorize('viewAny', Hpp::class); // hanya pemilik

        return $this->ok($laporan->ringkasan($request->input('mulai'), $request->input('sampai'), $request->input('metode'), true));
    }

    public function cetak(LaporanRequest $request, LaporanKeuanganService $laporan): View
    {
        $this->authorize('viewAny', Hpp::class);
        $metode = $request->input('metode') ?: null;
        $mulai = $request->input('mulai');
        $sampai = $request->input('sampai');

        return view('laporan.cetak', [
            'r' => $laporan->ringkasan($mulai, $sampai, $metode, true),
            'transaksi' => $laporan->daftarTransaksi($mulai, $sampai, $metode, false),
            'generatedAt' => now(),
        ]);
    }

    public function arusKas(LaporanRequest $request, LaporanKeuanganService $laporan): View
    {
        $this->authorize('viewAny', Hpp::class);

        return view('laporan.arus-kas', [
            'r' => $laporan->arusKas($request->input('mulai'), $request->input('sampai')),
            'generatedAt' => now(),
        ]);
    }
}
