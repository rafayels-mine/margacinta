<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Mengurai teks hasil pengenalan suara, mis. "Beli gas 20 ribu", menjadi
 * nominal dan kategori biaya. Hasil hanya usulan: pengguna wajib memeriksa
 * dan mengonfirmasi sebelum disimpan (BR-08).
 *
 * Catatan: pengenalan suara (speech-to-text) terjadi di sisi klien; parser
 * ini menerima teks angka ("20 ribu", "1,5 juta", "Rp 20.000").
 */
class SuaraParser
{
    private const SATUAN = [
        'ribu' => 1_000, 'rb' => 1_000, 'k' => 1_000,
        'juta' => 1_000_000, 'jt' => 1_000_000,
    ];

    /**
     * @param  Collection<int,\App\Models\BiayaOverhead>  $kategori
     * @return array{teks:string,nominal:?float,id_overhead:?int,nama_kategori:?string,perlu_konfirmasi:bool}
     */
    public function urai(string $teks, Collection $kategori): array
    {
        $cocok = $this->cariKategori($teks, $kategori);

        return [
            'teks' => $teks,
            'nominal' => $this->cariNominal($teks),
            'id_overhead' => $cocok?->id_overhead,
            'nama_kategori' => $cocok?->nama,
            'perlu_konfirmasi' => true,
        ];
    }

    public function cariNominal(string $teks): ?float
    {
        $teks = mb_strtolower($teks);

        if (! preg_match('/(\d+(?:[.,]\d+)*)\s*(ribu|rb|juta|jt|k)?\b/u', $teks, $m)) {
            return null;
        }

        $angka = $m[1];
        $satuan = $m[2] ?? '';

        if ($satuan !== '') {
            $nilai = (float) str_replace(',', '.', $angka);

            return round($nilai * self::SATUAN[$satuan], 2);
        }

        // Tanpa satuan: "20.000" / "20,000" = pemisah ribuan; "20,5" = desimal.
        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $angka)) {
            return (float) preg_replace('/[.,]/', '', $angka);
        }

        return (float) str_replace(',', '.', $angka);
    }

    private function cariKategori(string $teks, Collection $kategori): ?object
    {
        $teks = mb_strtolower($teks);
        $terbaik = null;
        $skorTerbaik = 0;

        foreach ($kategori as $k) {
            $kata = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($k->nama), -1, PREG_SPLIT_NO_EMPTY);
            $skor = 0;

            foreach ($kata as $w) {
                if (mb_strlen($w) >= 3 && preg_match('/\b'.preg_quote($w, '/').'\b/u', $teks)) {
                    $skor++;
                }
            }

            if ($skor > $skorTerbaik) {
                $skorTerbaik = $skor;
                $terbaik = $k;
            }
        }

        return $terbaik;
    }
}
