<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

/** Halaman Blade (shell). Halaman fitur diisi pada Tahap 4. */
class HalamanController extends Controller
{
    public function dashboard(Request $request, DashboardService $dashboard): View
    {
        $d = $request->user()->isPemilik() ? $dashboard->pemilik() : null;

        return view('dashboard', compact('d'));
    }

    public function panduanUi(): View
    {
        abort_unless(config('app.debug'), 404);

        return view('panduan-ui', [
            'contoh' => collect([
                ['nama' => 'Tepung Terigu', 'satuan' => 'kg', 'harga' => 12500, 'status' => 'Tersedia'],
                ['nama' => 'Gula Pasir', 'satuan' => 'kg', 'harga' => 16000, 'status' => 'Menipis'],
                ['nama' => 'Kelapa Parut', 'satuan' => 'pack', 'harga' => 9000, 'status' => 'Habis'],
            ]),
        ]);
    }
}
