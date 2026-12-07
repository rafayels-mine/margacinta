<?php

namespace App\Services;

use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Hpp;
use App\Models\Produk;
use Carbon\Carbon;

/**
 * Usulan pembagian biaya tenaga kerja dan overhead ke satu produk (FR-13).
 *
 * Aturan: biaya master dianggap biaya satu hari produksi yang ditanggung bersama
 * oleh semua produk yang dibuat pada hari itu, dibagi menurut proporsi jumlah unit
 * (dasar "proporsi unit produksi"). Ini hanya USULAN: pemilik wajib memeriksa dan
 * boleh mengoreksi (BR-07, E2E-13).
 */
class UsulanAlokasiService
{
    /**
     * @return array{baris: list<array<string,mixed>>, porsi: float, unit_lain: float}
     */
    public function usulkan(Produk $produk, float $jumlahHasil, ?Carbon $tanggal = null): array
    {
        $tanggal ??= now();

        $unitLain = (float) Hpp::whereDate('tanggal', $tanggal->toDateString())
            ->where('id_produk', '!=', $produk->id_produk)
            ->sum('jumlah_hasil');

        $total = $jumlahHasil + $unitLain;
        $porsi = $total > 0 ? $jumlahHasil / $total : 1.0;
        $persen = rtrim(rtrim(number_format($porsi * 100, 1, ',', ''), '0'), ',');
        $dasar = $unitLain > 0
            ? "proporsi unit produksi ({$persen}% dari ".rtrim(rtrim(number_format($total, 2, ',', ''), '0'), ',').' unit hari ini)'
            : 'proporsi unit produksi (100%: tidak ada produksi produk lain hari ini)';

        $baris = [];

        foreach (BiayaTenagaKerja::orderBy('jenis')->get() as $tk) {
            $baris[] = [
                'tipe' => 'tk', 'id' => $tk->id_tenaga_kerja, 'nama' => $tk->jenis,
                'nilai' => round((float) $tk->biaya * $porsi, 2), 'dasar' => $dasar,
            ];
        }

        foreach (BiayaOverhead::orderBy('nama')->get() as $oh) {
            $baris[] = [
                'tipe' => 'oh', 'id' => $oh->id_overhead, 'nama' => $oh->nama,
                'nilai' => round((float) $oh->biaya * $porsi, 2), 'dasar' => $dasar,
            ];
        }

        return ['baris' => $baris, 'porsi' => round($porsi, 4), 'unit_lain' => $unitLain];
    }
}
