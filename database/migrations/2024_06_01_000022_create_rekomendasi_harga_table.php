<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekomendasi_harga', function (Blueprint $table) {
            $table->id('id_rekomendasi');
            $table->unsignedBigInteger('id_hpp');
            $table->unsignedBigInteger('id_produk');
            $table->decimal('harga_rekomendasi', 15, 2);
            $table->decimal('margin_target', 8, 2);
            $table->text('dasar_perhitungan')->nullable();
            $table->enum('status', ['menunggu', 'diterima', 'ditolak'])->default('menunggu');
            $table->timestamps();

            $table->foreign('id_hpp')->references('id_hpp')->on('hpp')->restrictOnDelete();
            $table->foreign('id_produk')->references('id_produk')->on('produk')->restrictOnDelete();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekomendasi_harga');
    }
};
