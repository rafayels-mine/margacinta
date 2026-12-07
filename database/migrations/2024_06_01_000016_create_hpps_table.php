<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hpp', function (Blueprint $table) {
            $table->id('id_hpp');
            $table->unsignedBigInteger('id_produk');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->date('tanggal');
            $table->decimal('jumlah_hasil', 15, 2);
            $table->decimal('total_bahan', 15, 2)->default(0);
            $table->decimal('total_tenaga_kerja', 15, 2)->default(0);
            $table->decimal('total_overhead', 15, 2)->default(0);
            $table->decimal('total_biaya_produksi', 15, 2)->default(0);
            $table->decimal('hpp_per_unit', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_produk')->references('id_produk')->on('produk')->restrictOnDelete();
            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->index(['id_produk', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hpp');
    }
};
