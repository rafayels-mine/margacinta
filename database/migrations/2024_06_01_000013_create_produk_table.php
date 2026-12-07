<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->id('id_produk');
            $table->string('nama_produk');
            $table->string('gambar')->nullable();
            $table->decimal('harga_jual', 15, 2)->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->index('nama_produk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
