<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiayaOverheadRequest;
use App\Models\BiayaOverhead;
use Illuminate\Http\JsonResponse;

class BiayaOverheadController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', BiayaOverhead::class);

        return response()->json(BiayaOverhead::orderBy('nama')->paginate(15));
    }

    public function store(BiayaOverheadRequest $request): JsonResponse
    {
        $this->authorize('create', BiayaOverhead::class);

        return $this->ok(BiayaOverhead::create($request->validated())->refresh(), 201, 'Biaya overhead tersimpan.');
    }

    public function show(BiayaOverhead $overhead): JsonResponse
    {
        $this->authorize('view', $overhead);

        return $this->ok($overhead);
    }

    public function update(BiayaOverheadRequest $request, BiayaOverhead $overhead): JsonResponse
    {
        $this->authorize('update', $overhead);
        $overhead->update($request->validated());

        return $this->ok($overhead->refresh(), 200, 'Biaya overhead diperbarui.');
    }

    public function destroy(BiayaOverhead $overhead): JsonResponse
    {
        $this->authorize('delete', $overhead);

        if ($tolak = $this->tolakJikaDipakai(
            $overhead->alokasiBiaya()->exists() || $overhead->pencatatanBiaya()->exists(),
            'Biaya overhead sudah dipakai pada HPP atau pencatatan biaya dan tidak dapat dihapus.'
        )) {
            return $tolak;
        }

        $overhead->delete();

        return $this->ok(null, 200, 'Biaya overhead dihapus.');
    }
}
