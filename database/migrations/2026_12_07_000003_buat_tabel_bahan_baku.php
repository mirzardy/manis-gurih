<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // stok bahan digabung ke tabel ini (dulu tabel StokBahan terpisah)
        Schema::create('bahan_baku', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('satuan', 20);
            $t->decimal('stok_tersedia', 12, 2)->default(0);
            $t->decimal('stok_minimum', 12, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};
