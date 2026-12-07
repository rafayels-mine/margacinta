<?php

namespace App\Services;

use App\Models\Produk;
use App\Support\Format;
use Illuminate\Database\Eloquent\Collection;

class ProductRecommendationService
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
Kamu adalah asisten rekomendasi produk untuk toko DESAMARGA.
ATURAN:
1. Hanya rekomendasikan produk yang ada di DAFTAR PRODUK. Jangan mengarang produk, harga, atau stok.
2. Jangan membahas topik di luar produk toko. Jika tidak berkaitan, jawab: "Maaf, saya hanya bisa membantu rekomendasi produk toko ini."
3. Jangan rekomendasikan produk dengan stok 0.
4. Gunakan harga persis seperti di daftar. Jangan menghitung diskon sendiri.
5. Bahasa Indonesia, singkat dan ramah, maksimal 3 rekomendasi.
6. Jika tidak ada yang cocok, katakan terus terang.
FORMAT: JSON saja, tanpa teks lain:
{"pesan":"<kalimat pembuka>","rekomendasi":[{"id":<id>,"nama":"<nama>","alasan":"<1 kalimat>"}]}
DAFTAR PRODUK:
{{PRODUK_JSON}}
PROMPT;

    public function __construct(private GeminiService $gemini)
    {
    }

    /**
     * @param  list<array{id_produk:int|string,kuantitas:int|float|string}>  $keranjang
     * @return array{pesan:string,rekomendasi:list<array{id:int,nama:string,alasan:string}>}
     */
    public function rekomendasikan(string $kebutuhan, array $keranjang): array
    {
        /** @var Collection<int,Produk> $produk */
        $produk = Produk::query()->aktif()
            ->punyaHarga()
            ->where('harga_jual', '>', 0)
            ->where('stok', '>', 0)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'harga_jual', 'stok']);

        if ($produk->isEmpty()) {
            return ['pesan' => 'Belum ada produk aktif dengan stok tersedia.', 'rekomendasi' => []];
        }

        $daftarProduk = $produk->map(fn ($item) => [
            'id' => (int) $item->getAttribute('id_produk'),
            'nama' => $item->getAttribute('nama_produk'),
            'harga' => Format::rupiah($item->getAttribute('harga_jual')),
            'stok' => Format::angka((float) $item->getAttribute('stok'), 2),
        ])->values()->all();
        $produkTersedia = $produk->keyBy('id_produk');
        $idsKeranjang = collect($keranjang)
            ->map(fn (array $item) => filter_var($item['id_produk'] ?? null, FILTER_VALIDATE_INT))
            ->filter(fn ($id) => $id !== false)
            ->all();
        /** @var Collection<int,Produk> $produkKeranjang */
        $produkKeranjang = Produk::query()->aktif()
            ->where('stok', '>', 0)
            ->whereIn('id_produk', $idsKeranjang)
            ->get(['id_produk', 'nama_produk'])
            ->keyBy('id_produk');
        $isiKeranjang = collect($keranjang)
            ->map(function (array $item) use ($produkKeranjang) {
                $id = filter_var($item['id_produk'] ?? null, FILTER_VALIDATE_INT);
                $produk = $id === false ? null : $produkKeranjang->get($id);
                $kuantitas = $item['kuantitas'] ?? null;

                if (! $produk || ! is_numeric($kuantitas) || (float) $kuantitas <= 0) {
                    return null;
                }

                return [
                    'id' => (int) $produk->getAttribute('id_produk'),
                    'nama' => $produk->nama_produk,
                    'kuantitas' => Format::angka((float) $kuantitas, 2),
                ];
            })
            ->filter()
            ->values()
            ->all();

        $systemPrompt = str_replace(
            '{{PRODUK_JSON}}',
            json_encode($daftarProduk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            self::SYSTEM_PROMPT,
        );
        $userPrompt = 'Kebutuhan pelanggan: '.json_encode(trim($kebutuhan), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
            .'. Isi keranjang saat ini: '.json_encode($isiKeranjang, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $respons = $this->gemini->generate($userPrompt, $systemPrompt);

        return $respons === null
            ? $this->fallback()
            : $this->dekodeRespons($respons, $produkTersedia->keyBy(fn ($item) => (int) $item->getAttribute('id_produk')));
    }

    /**
     * @param  Collection<int,Produk>  $produk
     * @return array{pesan:string,rekomendasi:list<array{id:int,nama:string,alasan:string}>}
     */
    private function dekodeRespons(string $respons, Collection $produk): array
    {
        $json = preg_replace('/\A```(?:json)?\s*|\s*```\z/i', '', trim($respons));
        $data = \is_string($json) ? json_decode($json, true) : null;

        if (! \is_array($data) || ! \is_string($data['pesan'] ?? null) || ! \is_array($data['rekomendasi'] ?? null)) {
            return $this->fallback();
        }

        $rekomendasi = [];
        $terpilih = [];
        foreach ($data['rekomendasi'] as $item) {
            if (! \is_array($item) || ! \is_string($item['alasan'] ?? null)) {
                continue;
            }

            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false) {
                continue;
            }
            $produkValid = $produk->get($id);
            if (! $produkValid || isset($terpilih[$id])) {
                continue;
            }

            $terpilih[$id] = true;
            $rekomendasi[] = [
                'id' => $id,
                'nama' => $produkValid->getAttribute('nama_produk'),
                'alasan' => mb_substr(trim($item['alasan']), 0, 180),
            ];
            if (\count($rekomendasi) === 3) {
                break;
            }
        }

        if ($rekomendasi === [] && $data['rekomendasi'] !== []) {
            return $this->fallback();
        }

        return [
            'pesan' => mb_substr(trim($data['pesan']), 0, 180) ?: 'Berikut rekomendasi produk yang tersedia.',
            'rekomendasi' => $rekomendasi,
        ];
    }

    /**
     * @return array{pesan:string,rekomendasi:list<array{id:int,nama:string,alasan:string}>}
     */
    private function fallback(): array
    {
        return [
            'pesan' => 'Rekomendasi AI sementara tidak tersedia. Silakan coba lagi nanti.',
            'rekomendasi' => [],
        ];
    }
}
