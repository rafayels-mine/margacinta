<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_penjualan', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending');
            $table->string('midtrans_order_id')->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->timestamp('paid_at')->nullable();
        });

        DB::table('transaksi_penjualan')
            ->whereIn('id_penjualan', DB::table('pembayaran')->select('id_penjualan')->where('status', 'lunas'))
            ->update(['payment_status' => 'lunas']);
    }

    public function down(): void
    {
        Schema::table('transaksi_penjualan', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'midtrans_order_id', 'snap_token', 'paid_at']);
        });
    }
};
