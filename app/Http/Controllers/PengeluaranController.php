<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengeluaranRequest;
use App\Http\Requests\SuaraRequest;
use App\Models\BiayaOverhead;
use App\Models\PencatatanBiaya;
use App\Services\PengeluaranService;
use App\Services\SuaraParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengeluaranController extends Controller
{
    public function __construct(private PengeluaranService $pengeluaran)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PencatatanBiaya::class);

        return response()->json(
            PencatatanBiaya::with('biayaOverhead')
                ->when($request->query('mulai') && $request->query('sampai'), fn ($q) => $q->periode(
                    $request->query('mulai').' 00:00:00',
                    $request->query('sampai').' 23:59:59'
                ))
                ->latest('tanggal')->latest('id_pencatatan_biaya')->paginate(15)
        );
    }

    /** Hanya mengurai teks suara menjadi usulan; belum menyimpan (BR-08). */
    public function urai(SuaraRequest $request, SuaraParser $parser): JsonResponse
    {
        $this->authorize('create', PencatatanBiaya::class);

        return $this->ok($parser->urai($request->input('teks'), BiayaOverhead::all()));
    }

    public function store(PengeluaranRequest $request): JsonResponse
    {
        $this->authorize('create', PencatatanBiaya::class);

        $biaya = $this->pengeluaran->catat(
            $request->user(),
            (int) $request->input('id_overhead'),
            (float) $request->input('jumlah'),
            $request->input('sumber'),
            $request->input('deskripsi'),
            $request->input('tanggal'),
        );

        return $this->ok($biaya, 201, 'Pengeluaran tercatat.');
    }

    public function show(PencatatanBiaya $pengeluaran): JsonResponse
    {
        $this->authorize('view', $pengeluaran);

        return $this->ok($pengeluaran->load('biayaOverhead'));
    }
}
