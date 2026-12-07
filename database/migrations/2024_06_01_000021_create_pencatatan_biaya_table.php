<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pencatatan_biaya', function (Blueprint $table) {
            $table->id('id_pencatatan_biaya');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_overhead');
            $table->dateTime('tanggal');
            $table->decimal('jumlah', 15, 2);
            $table->enum('sumber', ['manual', 'ikon', 'suara'])->default('manual');
            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('id_overhead')->references('id_overhead')->on('biaya_overhead')->restrictOnDelete();
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pencatatan_biaya');
    }
};
