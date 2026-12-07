<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiayaTenagaKerjaRequest;
use App\Models\BiayaTenagaKerja;
use Illuminate\Http\JsonResponse;

class BiayaTenagaKerjaController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', BiayaTenagaKerja::class);

        return response()->json(BiayaTenagaKerja::orderBy('jenis')->paginate(15));
    }

    public function store(BiayaTenagaKerjaRequest $request): JsonResponse
    {
        $this->authorize('create', BiayaTenagaKerja::class);

        return $this->ok(BiayaTenagaKerja::create($request->validated())->refresh(), 201, 'Biaya tenaga kerja tersimpan.');
    }

    public function show(BiayaTenagaKerja $tenagaKerja): JsonResponse
    {
        $this->authorize('view', $tenagaKerja);

        return $this->ok($tenagaKerja);
    }

    public function update(BiayaTenagaKerjaRequest $request, BiayaTenagaKerja $tenagaKerja): JsonResponse
    {
        $this->authorize('update', $tenagaKerja);
        $tenagaKerja->update($request->validated());

        return $this->ok($tenagaKerja->refresh(), 200, 'Biaya tenaga kerja diperbarui.');
    }

    public function destroy(BiayaTenagaKerja $tenagaKerja): JsonResponse
    {
        $this->authorize('delete', $tenagaKerja);

        if ($tolak = $this->tolakJikaDipakai(
            $tenagaKerja->alokasiBiaya()->exists(),
            'Biaya tenaga kerja sudah dipakai pada perhitungan HPP dan tidak dapat dihapus.'
        )) {
            return $tolak;
        }

        $tenagaKerja->delete();

        return $this->ok(null, 200, 'Biaya tenaga kerja dihapus.');
    }
}
