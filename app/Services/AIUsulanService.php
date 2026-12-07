<?php

namespace App\Services;

use App\Enums\MetodeMargin;
use App\Models\Produk;
use Illuminate\Support\Str;

/**
 * Saran AI (Google Gemini) untuk tiga perhitungan di menu Perhitungan:
 * HPP (alokasi biaya), Analisis Keuntungan (target margin), dan Harga Rekomendasi.
 *
 * Prinsip BR-07: AI hanya memberikan USULAN. Pemilik wajib memeriksa, boleh
 * mengubah, dan harus menyetujui sebelum disimpan. AI tidak menetapkan harga
 * atau mengubah alokasi secara otomatis tanpa persetujuan pengguna.
 *
 * Setiap metode mengembalikan array usulan yang siap ditampilkan ke user.
 * Jika AI tidak tersedia (api key kosong atau gagal), kembali null agar UI
 * tetap bisa fallback ke usulan aturan / input manual.
 */
class AIUsulanService
{
    public function __construct(private GeminiService $gemini) {}

    /** Apakah AI aktif dan siap dipakai? */
    public function aktif(): bool
    {
        return $this->gemini->aktif();
    }

    /**
     * USULAN alokasi tenaga kerja dan overhead untuk satu produk (FR-13 / AI-02).
     *
     * @return array|null ['baris' => [...], 'catatan' => '...'] atau null kalau AI mati/gagal.
     *   Setiap baris: ['tipe' => 'tk'|'oh', 'nama' => string, 'nilai' => float, 'dasar' => string]
     */
    public function usulanAlokasi(Produk $produk, float $jumlahHasil, array $biayaMaster): ?array
    {
        $daftar = collect($biayaMaster)->map(fn ($b) => '- '.$b['jenis'].' '.$b['nama'].' : Rp '.number_format((float) $b['biaya'], 0, ',', '.'))
            ->implode("\n");

        $prompt = <<<PROMPT
Anda adalah asisten pengajaran biaya produksi untuk UMKM. Berikan USULAN pembagian
biaya tenaga kerja dan overhead ke satu produk. Ini HANYA usulan, pemilik wajib
memeriksa dan boleh mengubah sebelum disimpan. Jangan menetapkan otomatis.

Produk: __NAMA_PRODUK__
Jumlah hasil produksi: __JUMLAH__ unit
Biaya master per hari produksi (sebelum dibagi):
__DAFTAR_BIAYA__

Tugas: bagi setiap biaya ke produk ini berdasarkan proporsi wajar (mis. proporsi unit
produksi hari ini, atau estimasi waktu/kapasitas). Untuk setiap baris berikan alasan
satu kalimat yang mudah dipahami pemilik UMKM.

Balas HANYA dalam JSON, tanpa markdown code block, tanpa teks lain:
{"baris":[{"tipe":"tk","nama":"...","nilai":12345.67,"dasar":"..."},...],"catatan":"penjelasan singkat untuk pemilik"}
PROMPT;

        $prompt = str_replace(['__NAMA_PRODUK__', '__JUMLAH__', '__DAFTAR_BIAYA__'], [
            $produk->nama_produk, (string) $jumlahHasil, $daftar,
        ], $prompt);

        $teks = $this->gemini->generate($prompt);

        return $teks === null ? null : $this->dekodeUsulan($teks);
    }

    /**
     * USULAN target margin (%) untuk simulasi harga jual (AI-01).
     *
     * @return array|null ['persen' => float, 'metode' => 'margin'|'markup', 'alasan' => string] atau null.
     */
    public function usulanMargin(float $hpp, float $hargaSekarang = 0, ?string $kompetitor = null): ?array
    {
        $hppTxt = 'Rp '.number_format($hpp, 0, ',', '.');
        $konteks = $hargaSekarang > 0
            ? 'Harga jual saat ini produk ini: Rp '.number_format($hargaSekarang, 0, ',', '.').'.'
            : 'Belum ada harga jual yang ditetapkan.';
        $kompetitorTxt = $kompetitor !== null
            ? 'Harga pesaing mirip: Rp '.number_format((float) $kompetitor, 0, ',', '.').'.'
            : '';

        $prompt = <<<PROMPT
Anda adalah asisten penetapan harga untuk UMKM. Berikan USULAN target margin
untuk harga jual satu produk. Ini HANYA usulan, pemilik wajib memeriksa dan
boleh mengubah sebelum menyetujui. Jangan menetapkan harga otomatis.

HPP per unit: __HPP__
__KONTEKS__ __KOMPETITOR__

Tugas: sarankan persentase target (10-60%) dan metode (margin = % dari harga jual,
atau markup = % di atas HPP), dengan alasan singkat untuk pemilik UMKM. Hindari
margin terlalu rendah (di bawah 10%) dan terlalu tinggi (di atas 70%) kecuali ada
alasan kuat.

Balas HANYA dalam JSON, tanpa markdown code block, tanpa teks lain:
{"persen":40,"metode":"margin","alasan":"..."}
PROMPT;

        $prompt = str_replace(['__HPP__', '__KONTEKS__', '__KOMPETITOR__'], [$hppTxt, $konteks, $kompetitorTxt], $prompt);

        $teks = $this->gemini->generate($prompt);

        return $teks === null ? null : $this->dekodeMargin($teks);
    }

    /**
     * USULAN harga jual (AI-01) untuk rekomendasi harga.
     *
     * @return array|null ['harga_jual' => float, 'margin_target' => float, 'alasan' => string] atau null.
     */
    public function usulanHarga(float $hpp, float $persenTarget, MetodeMargin $metode): ?array
    {
        $hppTxt = 'Rp '.number_format($hpp, 0, ',', '.');

        $prompt = <<<PROMPT
Anda adalah asisten penetapan harga untuk UMKM. Berikan USULAN harga jual satu
produk berdasarkan HPP dan target keuntungan. Ini HANYA usulan, pemilik wajib
memeriksa dan boleh mengubah sebelum menyetujui. Jangan menetapkan harga otomatis.

HPP per unit: __HPP__
Target: __TARGET__% (__METODE__).

Tugas: hitung harga jual yang wajar dan berikan alasan singkat. Sertakan peringatan
jika harga terlalu rendah (rugi) atau terlalu tinggi (sulit bersaing).

Balas HANYA dalam JSON, tanpa markdown code block, tanpa teks lain:
{"harga_jual":12345,"margin_target":40,"alasan":"..."}
PROMPT;

        $prompt = str_replace(['__HPP__', '__TARGET__', '__METODE__'], [$hppTxt, (string) $persenTarget, $metode->value], $prompt);

        $teks = $this->gemini->generate($prompt);

        return $teks === null ? null : $this->dekodeHarga($teks, $hpp, $persenTarget, $metode);
    }

    /** @return array|null */
    private function dekodeUsulan(string $teks): ?array
    {
        $json = $this->ambilJSON($teks);
        if ($json === null) {
            return null;
        }

        $baris = $json['baris'] ?? [];
        if (! is_array($baris)) {
            return null;
        }

        return [
            'baris' => array_values(array_filter(array_map(fn ($b) => [
                'tipe' => in_array($b['tipe'] ?? '', ['tk', 'oh']) ? $b['tipe'] : null,
                'nama' => (string) ($b['nama'] ?? ''),
                'nilai' => (float) ($b['nilai'] ?? 0),
                'dasar' => (string) ($b['dasar'] ?? ''),
            ], $baris), fn ($b) => $b['tipe'] !== null && $b['nama'] !== '' && $b['nilai'] >= 0)),
            'catatan' => (string) ($json['catatan'] ?? 'Usulan alokasi dari AI. Periksa sebelum disimpan.'),
        ];
    }

    /** @return array|null */
    private function dekodeMargin(string $teks): ?array
    {
        $json = $this->ambilJSON($teks);
        if ($json === null) {
            return null;
        }

        $persen = (float) ($json['persen'] ?? -1);
        $metode = Str::lower((string) ($json['metode'] ?? 'margin'));
        $alasan = (string) ($json['alasan'] ?? '');

        if ($persen < 0 || $persen > 100 || ! in_array($metode, ['margin', 'markup'])) {
            return null;
        }

        return ['persen' => round($persen, 2), 'metode' => $metode, 'alasan' => $alasan];
    }

    /** @return array|null */
    private function dekodeHarga(string $teks, float $hpp, float $persenTarget, MetodeMargin $metode): ?array
    {
        $json = $this->ambilJSON($teks);
        if ($json === null) {
            return null;
        }

        $harga = (float) ($json['harga_jual'] ?? -1);
        $target = (float) ($json['margin_target'] ?? -1);
        $alasan = (string) ($json['alasan'] ?? '');

        if ($harga <= 0 || $target < 0 || $target > 100) {
            return null;
        }

        return ['harga_jual' => round($harga, 2), 'margin_target' => round($target, 2), 'alasan' => $alasan];
    }

    /** Ekstrak objek JSON pertama dari teks respons AI. */
    private function ambilJSON(string $teks): ?array
    {
        $mulai = strpos($teks, '{');
        $akhir = strrpos($teks, '}');

        if ($mulai === false || $akhir === false || $akhir < $mulai) {
            return null;
        }

        $potongan = substr($teks, $mulai, $akhir - $mulai + 1);
        $data = json_decode($potongan, true);

        return is_array($data) ? $data : null;
    }
}
