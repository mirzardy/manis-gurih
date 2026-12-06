<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $t->string('metode', 20)->nullable(); // manual | midtrans
            $t->string('bukti_bayar')->nullable(); // path di disk private
            $t->decimal('jumlah_bayar', 12, 2);
            $t->string('status_bayar', 30)->default('menunggu'); // menunggu|menunggu_verifikasi|lunas|ditolak|dibatalkan|kedaluwarsa
            $t->string('midtrans_url', 500)->nullable();
            $t->string('midtrans_transaction_id')->nullable();
            $t->string('payment_type', 50)->nullable();
            $t->json('respons_midtrans')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('verified_at')->nullable();
            $t->dateTime('dibayar_pada')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
