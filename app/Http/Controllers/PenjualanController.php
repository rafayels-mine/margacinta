<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenjualanRequest;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use App\Services\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenjualanController extends Controller
{
    public function __construct(private PenjualanService $penjualan)
    {
    }

    /** Daftar produk aktif untuk kasir visual (hanya produk yang sudah berharga). */
    public function produk(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Produk::class);

        return $this->ok(
            Produk::aktif()->punyaHarga()->cari($this->cari($request))->orderBy('nama_produk')
                ->get(['id_produk', 'nama_produk', 'gambar', 'harga_jual', 'stok'])
        );
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', TransaksiPenjualan::class);
        $user = $request->user();

        return response()->json(
            TransaksiPenjualan::with('pembayaran')
                ->when(! $user->isPemilik(), fn ($q) => $q->where('id_user', $user->id_user))
                ->when($request->query('mulai') && $request->query('sampai'), fn ($q) => $q->periode(
                    $request->query('mulai').' 00:00:00',
                    $request->query('sampai').' 23:59:59'
                ))
                ->latest('tanggal')->latest('id_penjualan')->paginate(15)
        );
    }

    public function store(PenjualanRequest $request): JsonResponse
    {
        $this->authorize('create', TransaksiPenjualan::class);

        $hasil = $this->penjualan->catat(
            $request->user(),
            $request->input('items'),
            $request->input('metode'),
            $request->filled('jumlah_bayar') ? (float) $request->input('jumlah_bayar') : null,
            (float) $request->input('diskon', 0),
            (float) $request->input('biaya_tambahan', 0),
            $request->input('catatan'),
        );

        return $this->ok($hasil, 201, 'Transaksi tersimpan.');
    }

    public function show(TransaksiPenjualan $penjualan): JsonResponse
    {
        $this->authorize('view', $penjualan);

        return $this->ok($penjualan->load('detailPenjualan.produk', 'pembayaran', 'user:id_user,name'));
    }
}
