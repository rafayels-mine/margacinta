<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom', function (Blueprint $table) {
            $table->id('id_bom');
            $table->unsignedBigInteger('id_produk');
            $table->string('versi')->default('1.0');
            $table->boolean('is_active')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_produk')->references('id_produk')->on('produk')->cascadeOnDelete();
            $table->unique(['id_produk', 'versi']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom');
    }
};
