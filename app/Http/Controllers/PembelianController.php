<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembelianRequest;
use App\Models\Pembelian;
use App\Services\PembelianService;
use Illuminate\Http\JsonResponse;

class PembelianController extends Controller
{
    public function __construct(private PembelianService $pembelian)
    {
    }

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Pembelian::class);

        return response()->json(Pembelian::latest('tanggal')->latest('id_pembelian')->paginate(15));
    }

    public function store(PembelianRequest $request): JsonResponse
    {
        $this->authorize('create', Pembelian::class);

        $pembelian = $this->pembelian->catat(
            $request->user(),
            $request->input('items'),
            $request->input('pemasok'),
            $request->input('nomor_referensi'),
            $request->input('tanggal'),
            $request->input('catatan'),
        );

        return $this->ok($pembelian, 201, 'Pembelian tersimpan; stok dan harga bahan diperbarui.');
    }

    public function show(Pembelian $pembelian): JsonResponse
    {
        $this->authorize('view', $pembelian);

        return $this->ok($pembelian->load('detail.bahanBaku'));
    }
}
