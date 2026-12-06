<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Antrian pesan WhatsApp (semi-otomatis: admin klik link wa.me lalu menandai terkirim)
        Schema::create('notifikasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // penerima
            $t->foreignId('pesanan_id')->nullable()->constrained('pesanan')->nullOnDelete();
            $t->string('no_tujuan', 20)->nullable();
            $t->text('pesan');
            $t->string('status_kirim', 20)->default('belum_dikirim'); // belum_dikirim | sudah_dikirim
            $t->dateTime('dikirim_pada')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
