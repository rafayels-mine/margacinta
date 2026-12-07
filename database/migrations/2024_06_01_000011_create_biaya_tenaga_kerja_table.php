<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biaya_tenaga_kerja', function (Blueprint $table) {
            $table->id('id_tenaga_kerja');
            $table->string('jenis');
            $table->decimal('biaya', 15, 2);
            $table->enum('satuan_waktu', ['jam', 'hari', 'bulan'])->default('hari');
            $table->string('dasar_pembagian')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_tenaga_kerja');
    }
};
