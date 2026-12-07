<?php

namespace App\Http\Controllers;

use App\Http\Requests\BahanBakuRequest;
use App\Models\BahanBaku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BahanBakuController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', BahanBaku::class);

        return response()->json(
            BahanBaku::cari($this->cari($request))->orderBy('nama_bahan')->paginate(15)
        );
    }

    public function store(BahanBakuRequest $request): JsonResponse
    {
        $this->authorize('create', BahanBaku::class);

        return $this->ok(BahanBaku::create($request->validated())->refresh(), 201, 'Bahan baku tersimpan.');
    }

    public function show(BahanBaku $bahan): JsonResponse
    {
        $this->authorize('view', $bahan);

        return $this->ok($bahan);
    }

    public function update(BahanBakuRequest $request, BahanBaku $bahan): JsonResponse
    {
        $this->authorize('update', $bahan);
        $bahan->update($request->validated());

        return $this->ok($bahan->refresh(), 200, 'Bahan baku diperbarui.');
    }

    public function destroy(BahanBaku $bahan): JsonResponse
    {
        $this->authorize('delete', $bahan);

        if ($tolak = $this->tolakJikaDipakai(
            $bahan->bomDetail()->exists() || $bahan->detailPembelian()->exists(),
            'Bahan baku masih dipakai pada BOM atau pembelian dan tidak dapat dihapus.'
        )) {
            return $tolak;
        }

        $bahan->delete();

        return $this->ok(null, 200, 'Bahan baku dihapus.');
    }
}
