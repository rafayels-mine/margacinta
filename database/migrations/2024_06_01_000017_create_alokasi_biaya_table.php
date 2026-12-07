<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alokasi_biaya', function (Blueprint $table) {
            $table->id('id_alokasi');
            $table->unsignedBigInteger('id_hpp');
            $table->unsignedBigInteger('id_tenaga_kerja')->nullable();
            $table->unsignedBigInteger('id_overhead')->nullable();
            $table->decimal('nilai', 15, 2);
            $table->string('dasar')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_hpp')->references('id_hpp')->on('hpp')->cascadeOnDelete();
            $table->foreign('id_tenaga_kerja')->references('id_tenaga_kerja')->on('biaya_tenaga_kerja')->restrictOnDelete();
            $table->foreign('id_overhead')->references('id_overhead')->on('biaya_overhead')->restrictOnDelete();
            $table->index(['id_hpp', 'id_tenaga_kerja']);
            $table->index(['id_hpp', 'id_overhead']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alokasi_biaya');
    }
};
