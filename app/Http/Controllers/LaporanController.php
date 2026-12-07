<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Models\Hpp;
use App\Services\LaporanKeuanganService;
use Illuminate\Http\JsonResponse;

class LaporanController extends Controller
{
    public function ringkasan(LaporanRequest $request, LaporanKeuanganService $laporan): JsonResponse
    {
        $this->authorize('viewAny', Hpp::class); // hanya pemilik

        return $this->ok($laporan->ringkasan($request->input('mulai'), $request->input('sampai')));
    }
}
