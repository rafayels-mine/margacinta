<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $table) {
            $table->id('id_bahan');
            $table->string('nama_bahan');
            $table->string('satuan');
            $table->decimal('harga_beli', 15, 2);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('nama_bahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};
