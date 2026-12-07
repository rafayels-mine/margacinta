<?php

namespace App\Http\Controllers;

use App\Services\ProductRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductRecommendationController extends Controller
{
    public function __invoke(Request $request, ProductRecommendationService $rekomendasi): JsonResponse
    {
        $data = $request->validate([
            'kebutuhan' => ['required', 'string', 'max:500'],
            'keranjang' => ['nullable', 'array', 'max:80'],
            'keranjang.*.id_produk' => ['required', 'integer', 'distinct', 'min:1'],
            'keranjang.*.kuantitas' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ]);

        return response()->json($rekomendasi->rekomendasikan(
            $data['kebutuhan'],
            $data['keranjang'] ?? [],
        ));
    }
}
