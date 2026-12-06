<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_resep', function (Blueprint $t) {
            $t->id();
            $t->foreignId('resep_id')->constrained('resep')->cascadeOnDelete();
            $t->foreignId('bahan_baku_id')->constrained('bahan_baku');
            $t->decimal('jumlah', 12, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_resep');
    }
};
