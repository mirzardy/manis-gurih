<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Role hanya admin & pelanggan -> satu kolom di tabel users bawaan Laravel
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('pelanggan');
            $t->string('no_hp', 20)->nullable()->unique(); // format 62xxxxxxxxxx (kanal notifikasi WA)
            $t->string('alamat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['no_hp']);
            $t->dropColumn(['role', 'no_hp', 'alamat']);
        });
    }
};
