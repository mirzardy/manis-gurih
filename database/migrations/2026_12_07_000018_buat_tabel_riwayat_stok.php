<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salah satu dari bahan_baku_id / produk_id harus terisi (dijaga di aplikasi)
        Schema::create('riwayat_stok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bahan_baku_id')->nullable()->constrained('bahan_baku');
            $t->foreignId('produk_id')->nullable()->constrained('produk');
            $t->string('jenis_perubahan', 20); // masuk | keluar | koreksi
            $t->decimal('jumlah', 12, 2);      // koreksi boleh negatif
            $t->string('keterangan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_stok');
    }
};
