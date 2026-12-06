<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_po', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->string('nama', 100);
            $t->date('tanggal_buka');
            $t->date('tanggal_tutup');
            $t->unsignedInteger('kuota'); // maksimal jumlah pesanan
            $t->string('status', 20)->default('buka'); // buka | tutup | selesai
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_po');
    }
};
