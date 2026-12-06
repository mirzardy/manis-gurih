<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_bahan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('produksi_id')->constrained('produksi')->cascadeOnDelete();
            $t->foreignId('bahan_baku_id')->constrained('bahan_baku');
            $t->decimal('jumlah_dipakai', 12, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_bahan');
    }
};
