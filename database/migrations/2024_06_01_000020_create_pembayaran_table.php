<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('id_penjualan');
            $table->enum('metode', ['tunai', 'transfer_bank', 'qris']);
            $table->decimal('jumlah', 15, 2);
            $table->dateTime('tanggal');
            $table->enum('status', ['lunas', 'belum_lunas'])->default('belum_lunas');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_penjualan')->references('id_penjualan')->on('transaksi_penjualan')->cascadeOnDelete();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
