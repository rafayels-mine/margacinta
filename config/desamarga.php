<?php

return [
    /*
    | Smart pricing guardrail (PRD BR-09). Nilai dalam persen.
    | Margin dihitung sebagai persentase dari harga jual:
    |   margin% = (harga - HPP) / harga * 100
    */
    'guardrail' => [
        'margin_minimum' => (float) env('GUARDRAIL_MARGIN_MIN', 10),
        'margin_maksimum' => (float) env('GUARDRAIL_MARGIN_MAX', 70),
    ],

    // Pembulatan harga jual ke atas (rupiah). 0 = tanpa pembulatan.
    'pembulatan_harga' => (int) env('PEMBULATAN_HARGA', 0),

    /*
    | Google AI Studio (Gemini) — untuk saran AI pada perhitungan biaya, margin,
    | dan rekomendasi harga. AI hanya usulan; keputusan akhir tetap pada pengguna.
    | Dapatkan API key di https://aistudio.google.com/apikey
    */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
    ],
];
