<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $t) {
            $t->id();
            $t->string('kode_pesanan', 30)->unique(); // juga dipakai sebagai order_id Midtrans
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('periode_po_id')->nullable()->constrained('periode_po'); // NULL jika hanya ready stock
            $t->date('tanggal_ambil');
            $t->decimal('total', 12, 2);
            $t->unsignedInteger('kuota_terpakai')->default(0); // ceil(jumlah kue PO / 10); 0 jika hanya ready stock
            $t->string('status', 30);
            $t->dateTime('batas_bayar');
            $t->string('catatan')->nullable();
            $t->boolean('dibuat_oleh_admin')->default(false); // pesanan percobaan admin: dikecualikan dari laporan
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
