<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $t) {
            $t->id();
            $t->foreignId('resep_id')->nullable()->constrained('resep')->nullOnDelete();
            $t->string('nama', 100);
            $t->decimal('harga', 12, 2);
            $t->text('deskripsi')->nullable();
            $t->string('gambar')->nullable();
            $t->string('jenis_penjualan', 10); // ready | po
            $t->unsignedInteger('stok_ready')->default(0);
            $t->unsignedInteger('stok_minimum')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
