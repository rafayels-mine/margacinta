<?php

namespace App\Http\Controllers;

use App\Http\Requests\BomRequest;
use App\Models\Bom;
use App\Models\Produk;
use App\Services\BomService;
use Illuminate\Http\JsonResponse;

class BomController extends Controller
{
    public function __construct(private BomService $bom)
    {
    }

    public function index(Produk $produk): JsonResponse
    {
        $this->authorize('viewAny', Bom::class);

        return $this->ok($produk->bom()->with('bomDetail.bahanBaku')->latest('id_bom')->get());
    }

    public function store(BomRequest $request, Produk $produk): JsonResponse
    {
        $this->authorize('create', Bom::class);

        return $this->ok($this->bom->simpan($produk, $request->validated()), 201, 'BOM tersimpan.');
    }

    public function show(Bom $bom): JsonResponse
    {
        $this->authorize('view', $bom);

        return $this->ok($bom->load('produk', 'bomDetail.bahanBaku'));
    }

    public function update(BomRequest $request, Bom $bom): JsonResponse
    {
        $this->authorize('update', $bom);

        return $this->ok($this->bom->simpan($bom->produk, $request->validated(), $bom), 200, 'BOM diperbarui.');
    }

    public function destroy(Bom $bom): JsonResponse
    {
        $this->authorize('delete', $bom);
        $bom->delete();

        return $this->ok(null, 200, 'BOM dihapus.');
    }
}
