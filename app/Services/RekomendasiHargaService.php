<?php

namespace App\Services;

use App\Enums\MetodeMargin;
use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rekomendasi harga berbasis aturan. AI hanya merekomendasikan; pemilik
 * yang memutuskan (BR-07). Harga jual produk berubah hanya saat diterima.
 */
class RekomendasiHargaService
{
    public function __construct(private PricingService $pricing, private AktivitasLogger $logger)
    {
    }

    /** @return array{rekomendasi: RekomendasiHarga, simulasi: array<string,mixed>} */
    public function buat(Hpp $hpp, float $persen, MetodeMargin $metode): array
    {
        $sim = $this->pricing->simulasi((float) $hpp->hpp_per_unit, $persen, $metode);

        $rek = RekomendasiHarga::create([
            'id_hpp' => $hpp->id_hpp,
            'id_produk' => $hpp->id_produk,
            'harga_rekomendasi' => $sim['harga_jual'],
            'margin_target' => $persen,
            'dasar_perhitungan' => "Metode {$metode->value} {$persen}% atas HPP per unit Rp "
                .number_format((float) $hpp->hpp_per_unit, 2, ',', '.')
                .". Margin efektif {$sim['margin_persen']}%.",
            'status' => 'menunggu',
        ]);

        return ['rekomendasi' => $rek, 'simulasi' => $sim];
    }

    public function terima(RekomendasiHarga $rek, User $user): RekomendasiHarga
    {
        return DB::transaction(function () use ($rek, $user) {
            $rek = RekomendasiHarga::lockForUpdate()->findOrFail($rek->id_rekomendasi);
            $this->pastikanMenunggu($rek);

            $produk = Produk::lockForUpdate()->find($rek->id_produk);
            $lama = $produk->harga_jual;

            $produk->update(['harga_jual' => $rek->harga_rekomendasi]);
            $rek->update(['status' => 'diterima']);

            $this->logger->catat('terima_rekomendasi_harga', $produk, [
                'harga_jual' => ['dari' => $lama, 'ke' => $rek->harga_rekomendasi],
            ], null, $user);

            return $rek->refresh();
        });
    }

    public function tolak(RekomendasiHarga $rek, User $user): RekomendasiHarga
    {
        $this->pastikanMenunggu($rek);
        $rek->update(['status' => 'ditolak']);
        $this->logger->catat('tolak_rekomendasi_harga', $rek, null, null, $user);

        return $rek->refresh();
    }

    private function pastikanMenunggu(RekomendasiHarga $rek): void
    {
        if ($rek->status !== 'menunggu') {
            throw ValidationException::withMessages(['status' => 'Rekomendasi sudah diproses.']);
        }
    }
}
