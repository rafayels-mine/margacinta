<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kategori produk diringkas menjadi Makanan dan Minuman saja.
 * Madu TAKA (dulu "Makanan & Minuman / Hasil Alam") masuk Minuman;
 * kategori lain yang bukan Minuman menjadi Makanan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('produk')
            ->whereIn('kategori', ['Minuman', 'Makanan & Minuman / Hasil Alam'])
            ->update(['kategori' => 'Minuman']);

        DB::table('produk')
            ->whereNotNull('kategori')
            ->whereNotIn('kategori', ['Makanan', 'Minuman'])
            ->update(['kategori' => 'Makanan']);
    }

    public function down(): void
    {
        // Kategori rinci sebelumnya tidak disimpan; tidak dapat dikembalikan.
    }
};
