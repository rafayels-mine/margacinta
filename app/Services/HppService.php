<?php

namespace App\Services;

use App\Models\AlokasiBiaya;
use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Bom;
use App\Models\Hpp;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kalkulasi HPP (PRD 8.1):
 *   Total Biaya Produksi = Bahan Baku + Tenaga Kerja + Overhead (yang dialokasikan)
 *   HPP per Unit         = Total Biaya Produksi / Jumlah Hasil
 *
 * Asumsi: jumlah pada BOM adalah kebutuhan bahan untuk SATU batch produksi
 * yang menghasilkan `jumlah_hasil` unit.
 */
class HppService
{
    public function __construct(private AktivitasLogger $logger)
    {
    }

    /**
     * Hitung HPP tanpa menyimpan (pratinjau).
     *
     * @param  list<array<string,mixed>>  $alokasi  id_tenaga_kerja|id_overhead, nilai?, dasar?, catatan?
     * @return array<string,mixed>
     */
    public function hitung(Produk $produk, float $jumlahHasil, array $alokasi = []): array
    {
        if ($jumlahHasil <= 0) {
            throw ValidationException::withMessages(['jumlah_hasil' => 'Jumlah hasil produksi harus lebih dari 0.']);
        }

        $bom = $this->bomAktif($produk);

        $bahan = $bom->bomDetail->map(function ($d) {
            return [
                'id_bahan' => $d->id_bahan,
                'nama_bahan' => $d->bahanBaku->nama_bahan,
                'satuan' => $d->bahanBaku->satuan,
                'jumlah' => (float) $d->jumlah,
                'harga_beli' => (float) $d->bahanBaku->harga_beli,
                'subtotal' => round((float) $d->jumlah * (float) $d->bahanBaku->harga_beli, 2),
            ];
        })->values()->all();

        $rows = $this->normalisasiAlokasi($alokasi);

        $totalBahan = round(array_sum(array_column($bahan, 'subtotal')), 2);
        $totalTk = round($this->jumlahkan($rows, 'id_tenaga_kerja'), 2);
        $totalOh = round($this->jumlahkan($rows, 'id_overhead'), 2);
        $totalBiaya = round($totalBahan + $totalTk + $totalOh, 2);

        return [
            'id_produk' => $produk->id_produk,
            'id_bom' => $bom->id_bom,
            'jumlah_hasil' => $jumlahHasil,
            'bahan' => $bahan,
            'alokasi' => $rows,
            'total_bahan' => $totalBahan,
            'total_tenaga_kerja' => $totalTk,
            'total_overhead' => $totalOh,
            'total_biaya_produksi' => $totalBiaya,
            'hpp_per_unit' => round($totalBiaya / $jumlahHasil, 2),
        ];
    }

    /**
     * Hitung dan simpan HPP sebagai riwayat baru. Catatan HPP lama tidak
     * pernah diubah (BR-06). Bila $kurangiStok, stok bahan baku dikurangi
     * sesuai BOM (integrasi produksi dan persediaan).
     */
    public function simpan(User $user, Produk $produk, float $jumlahHasil, array $alokasi = [], ?string $tanggal = null, ?string $catatan = null, bool $kurangiStok = false): Hpp
    {
        return DB::transaction(function () use ($user, $produk, $jumlahHasil, $alokasi, $tanggal, $catatan, $kurangiStok) {
            $hasil = $this->hitung($produk, $jumlahHasil, $alokasi);

            if ($kurangiStok) {
                $this->kurangiStok($hasil['bahan']);
            }

            $hpp = Hpp::create([
                'id_produk' => $produk->id_produk,
                'id_user' => $user->id_user,
                'tanggal' => $tanggal ?? now()->toDateString(),
                'jumlah_hasil' => $jumlahHasil,
                'total_bahan' => $hasil['total_bahan'],
                'total_tenaga_kerja' => $hasil['total_tenaga_kerja'],
                'total_overhead' => $hasil['total_overhead'],
                'total_biaya_produksi' => $hasil['total_biaya_produksi'],
                'hpp_per_unit' => $hasil['hpp_per_unit'],
                'catatan' => $catatan,
            ]);

            foreach ($hasil['alokasi'] as $row) {
                AlokasiBiaya::create([
                    'id_hpp' => $hpp->id_hpp,
                    'id_tenaga_kerja' => $row['id_tenaga_kerja'],
                    'id_overhead' => $row['id_overhead'],
                    'nilai' => $row['nilai'],
                    'dasar' => $row['dasar'],
                    'catatan' => $row['catatan'] ?? null,
                ]);
            }

            $this->logger->catat('hitung_hpp', $hpp, [
                'hpp_per_unit' => $hasil['hpp_per_unit'],
                'stok_dikurangi' => $kurangiStok,
            ], null, $user);

            return $hpp->load('alokasiBiaya', 'produk');
        });
    }

    private function bomAktif(Produk $produk): Bom
    {
        $bom = $produk->bom()->aktif()->latest('id_bom')->with('bomDetail.bahanBaku')->first();

        if (! $bom || $bom->bomDetail->isEmpty()) {
            throw ValidationException::withMessages([
                'id_produk' => 'Produk belum memiliki BOM aktif beserta komposisi bahan.',
            ]);
        }

        return $bom;
    }

    /**
     * Setiap alokasi harus merujuk TEPAT SATU sumber biaya dan memiliki dasar
     * pembagian (BR-04). Nilai default = biaya pada master data.
     */
    private function normalisasiAlokasi(array $alokasi): array
    {
        $rows = [];

        foreach ($alokasi as $i => $a) {
            $idTk = $a['id_tenaga_kerja'] ?? null;
            $idOh = $a['id_overhead'] ?? null;

            if (($idTk === null) === ($idOh === null)) {
                throw ValidationException::withMessages([
                    "alokasi.$i" => 'Alokasi harus merujuk tepat satu tenaga kerja atau satu overhead.',
                ]);
            }

            $sumber = $idTk !== null ? BiayaTenagaKerja::find($idTk) : BiayaOverhead::find($idOh);

            if (! $sumber) {
                throw ValidationException::withMessages(["alokasi.$i" => 'Sumber biaya tidak ditemukan.']);
            }

            $dasar = trim((string) ($a['dasar'] ?? '')) ?: $sumber->dasar_pembagian;
            if (! $dasar) {
                throw ValidationException::withMessages([
                    "alokasi.$i.dasar" => 'Dasar pembagian biaya wajib diisi (BR-04).',
                ]);
            }

            $nilai = isset($a['nilai']) ? (float) $a['nilai'] : (float) $sumber->biaya;
            if ($nilai < 0) {
                throw ValidationException::withMessages(["alokasi.$i.nilai" => 'Nilai alokasi tidak boleh negatif.']);
            }

            $rows[] = [
                'id_tenaga_kerja' => $idTk,
                'id_overhead' => $idOh,
                'nama' => $idTk !== null ? $sumber->jenis : $sumber->nama,
                'nilai' => round($nilai, 2),
                'dasar' => $dasar,
                'catatan' => $a['catatan'] ?? null,
            ];
        }

        return $rows;
    }

    private function jumlahkan(array $rows, string $kunci): float
    {
        return (float) array_sum(array_map(
            fn ($r) => $r[$kunci] !== null ? $r['nilai'] : 0,
            $rows
        ));
    }

    private function kurangiStok(array $bahan): void
    {
        foreach ($bahan as $b) {
            $model = BahanBaku::lockForUpdate()->find($b['id_bahan']);

            if ((float) $model->stok < $b['jumlah']) {
                throw ValidationException::withMessages([
                    'kurangi_stok' => "Stok {$model->nama_bahan} tidak cukup (tersedia {$model->stok}, dibutuhkan {$b['jumlah']}).",
                ]);
            }

            $model->decrement('stok', $b['jumlah']);
        }
    }
}
