<?php

namespace App\Http\Controllers;

use App\Http\Requests\HppRequest;
use App\Models\Hpp;
use App\Models\Produk;
use App\Services\HppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HppController extends Controller
{
    public function __construct(private HppService $hpp)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Hpp::class);

        return response()->json(
            Hpp::with('produk')
                ->when($request->query('id_produk'), fn ($q, $id) => $q->where('id_produk', $id))
                ->latest('tanggal')->latest('id_hpp')
                ->paginate(15)
        );
    }

    /** Pratinjau perhitungan HPP tanpa menyimpan. */
    public function hitung(HppRequest $request): JsonResponse
    {
        $this->authorize('create', Hpp::class);

        $hasil = $this->hpp->hitung(
            Produk::findOrFail($request->input('id_produk')),
            (float) $request->input('jumlah_hasil'),
            $request->input('alokasi', [])
        );

        return $this->ok($hasil);
    }

    public function store(HppRequest $request): JsonResponse
    {
        $this->authorize('create', Hpp::class);

        $hpp = $this->hpp->simpan(
            $request->user(),
            Produk::findOrFail($request->input('id_produk')),
            (float) $request->input('jumlah_hasil'),
            $request->input('alokasi', []),
            $request->input('tanggal'),
            $request->input('catatan'),
            $request->boolean('kurangi_stok'),
        );

        return $this->ok($hpp, 201, 'HPP tersimpan.');
    }

    public function show(Hpp $hpp): JsonResponse
    {
        $this->authorize('view', $hpp);

        return $this->ok($hpp->load('produk', 'alokasiBiaya.tenagaKerja', 'alokasiBiaya.overhead'));
    }
}
