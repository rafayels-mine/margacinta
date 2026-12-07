<?php

namespace App\Http\Controllers;

use App\Enums\MetodeMargin;
use App\Http\Requests\RekomendasiHargaRequest;
use App\Http\Requests\SimulasiHargaRequest;
use App\Models\Hpp;
use App\Models\Produk;
use App\Models\RekomendasiHarga;
use App\Services\AktivitasLogger;
use App\Services\PricingService;
use App\Services\RekomendasiHargaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HargaController extends Controller
{
    public function __construct(private PricingService $pricing, private RekomendasiHargaService $rekomendasi)
    {
    }

    /** Simulasi harga jual dari HPP + target margin/markup (tidak menyimpan). */
    public function simulasi(SimulasiHargaRequest $request): JsonResponse
    {
        $this->authorize('create', Hpp::class);

        $hpp = $request->filled('id_hpp')
            ? (float) Hpp::findOrFail($request->input('id_hpp'))->hpp_per_unit
            : (float) $request->input('hpp_per_unit');

        return $this->ok($this->pricing->simulasi(
            $hpp,
            (float) $request->input('persen'),
            MetodeMargin::from($request->input('metode'))
        ));
    }

    public function indexRekomendasi(Request $request): JsonResponse
    {
        $this->authorize('viewAny', RekomendasiHarga::class);

        return response()->json(
            RekomendasiHarga::with('produk')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest('id_rekomendasi')->paginate(15)
        );
    }

    public function buatRekomendasi(RekomendasiHargaRequest $request): JsonResponse
    {
        $this->authorize('create', RekomendasiHarga::class);

        $hasil = $this->rekomendasi->buat(
            Hpp::findOrFail($request->input('id_hpp')),
            (float) $request->input('persen'),
            MetodeMargin::from($request->input('metode'))
        );

        return $this->ok($hasil, 201, 'Rekomendasi harga dibuat; menunggu keputusan pemilik.');
    }

    public function terima(Request $request, RekomendasiHarga $rekomendasi): JsonResponse
    {
        $this->authorize('update', $rekomendasi);

        return $this->ok($this->rekomendasi->terima($rekomendasi, $request->user()), 200, 'Rekomendasi diterima; harga jual produk diperbarui.');
    }

    public function tolak(Request $request, RekomendasiHarga $rekomendasi): JsonResponse
    {
        $this->authorize('update', $rekomendasi);

        return $this->ok($this->rekomendasi->tolak($rekomendasi, $request->user()), 200, 'Rekomendasi ditolak.');
    }

    /**
     * Pemilik menetapkan harga akhir. Guardrail hanya memperingatkan
     * (BR-09); keputusan tetap pada pemilik (BR-07).
     */
    public function tetapkan(Request $request, Produk $produk, AktivitasLogger $logger): JsonResponse
    {
        $this->authorize('update', $produk);
        $this->authorize('viewAny', Hpp::class);

        $data = $request->validate(['harga_jual' => ['required', 'numeric', 'gt:0', 'max:9999999999999']]);

        $hpp = $produk->hpp()->latest('tanggal')->latest('id_hpp')->first();
        $peringatan = $hpp
            ? $this->pricing->guardrail((float) $hpp->hpp_per_unit, (float) $data['harga_jual'])
            : [['kode' => 'HPP_BELUM_ADA', 'level' => 'peringatan', 'pesan' => 'Produk belum memiliki perhitungan HPP.']];

        $lama = $produk->harga_jual;
        $produk->update(['harga_jual' => $data['harga_jual']]);
        $logger->catat('tetapkan_harga', $produk, ['harga_jual' => ['dari' => $lama, 'ke' => $data['harga_jual']]], null, $request->user());

        return $this->ok(['produk' => $produk->refresh(), 'peringatan' => $peringatan], 200, 'Harga jual ditetapkan.');
    }
}
