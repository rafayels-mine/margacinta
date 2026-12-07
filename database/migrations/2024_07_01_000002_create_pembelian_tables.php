<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelian', function (Blueprint $table) {
            $table->id('id_pembelian');
            $table->unsignedBigInteger('id_user');
            $table->dateTime('tanggal');
            $table->string('pemasok')->nullable();
            $table->string('nomor_referensi')->nullable();
            $table->decimal('total', 15, 2);
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->index('tanggal');
        });

        Schema::create('detail_pembelian', function (Blueprint $table) {
            $table->id('id_detail_pembelian');
            $table->unsignedBigInteger('id_pembelian');
            $table->unsignedBigInteger('id_bahan');
            $table->decimal('kuantitas', 15, 2);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
            $table->foreign('id_pembelian')->references('id_pembelian')->on('pembelian')->cascadeOnDelete();
            $table->foreign('id_bahan')->references('id_bahan')->on('bahan_baku')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pembelian');
        Schema::dropIfExists('pembelian');
    }
};
