<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biaya_overhead', function (Blueprint $table) {
            $table->id('id_overhead');
            $table->string('nama');
            $table->decimal('biaya', 15, 2);
            $table->string('dasar_pembagian')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_overhead');
    }
};
