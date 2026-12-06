<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('periode_po_id')->nullable()->constrained('periode_po');
            $t->date('tanggal_produksi');
            $t->string('status', 20)->default('rencana'); // rencana | berjalan | selesai
            $t->string('catatan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produksi');
    }
};
