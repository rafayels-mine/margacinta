<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bom_detail', function (Blueprint $table) {
            $table->id('id_bom_detail');
            $table->unsignedBigInteger('id_bom');
            $table->unsignedBigInteger('id_bahan');
            $table->decimal('jumlah', 15, 2);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_bom')->references('id_bom')->on('bom')->cascadeOnDelete();
            $table->foreign('id_bahan')->references('id_bahan')->on('bahan_baku')->restrictOnDelete();
            $table->unique(['id_bom', 'id_bahan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bom_detail');
    }
};
