<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdukRequest;
use App\Models\Produk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Produk::class);

        return response()->json(
            Produk::cari($this->cari($request))->orderBy('nama_produk')->paginate(15)
        );
    }

    public function store(ProdukRequest $request): JsonResponse
    {
        $this->authorize('create', Produk::class);

        return $this->ok(Produk::create($request->validated())->refresh(), 201, 'Produk tersimpan.');
    }

    public function show(Produk $produk): JsonResponse
    {
        $this->authorize('view', $produk);

        return $this->ok($produk->load('bom.bomDetail.bahanBaku'));
    }

    public function update(ProdukRequest $request, Produk $produk): JsonResponse
    {
        $this->authorize('update', $produk);
        $produk->update($request->validated());

        return $this->ok($produk->refresh(), 200, 'Produk diperbarui.');
    }

    public function destroy(Produk $produk): JsonResponse
    {
        $this->authorize('delete', $produk);

        if ($tolak = $this->tolakJikaDipakai(
            $produk->hpp()->exists() || $produk->detailPenjualan()->exists() || $produk->rekomendasiHarga()->exists(),
            'Produk sudah memiliki HPP atau transaksi dan tidak dapat dihapus.'
        )) {
            return $tolak;
        }

        $produk->delete();

        return $this->ok(null, 200, 'Produk dihapus.');
    }
}
