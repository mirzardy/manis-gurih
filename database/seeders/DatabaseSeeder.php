<?php

namespace Database\Seeders;

use App\Models\PeriodePo;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // GANTI password admin setelah login pertama!
        $admin = User::where('email', 'admin@manisgurih.test')->first()
            ?? User::forceCreate([
                'name' => 'Admin Manis Gurih',
                'email' => 'admin@manisgurih.test',
                'password' => 'admin12345',
                'role' => 'admin',
                'no_hp' => '6281200000001',
                'email_verified_at' => now(),
            ]);

        if (! User::where('email', 'pelanggan@manisgurih.test')->exists()) {
            User::forceCreate([
                'name' => 'Pelanggan Contoh',
                'email' => 'pelanggan@manisgurih.test',
                'password' => 'pelanggan123',
                'role' => 'pelanggan',
                'no_hp' => '6281200000002',
                'email_verified_at' => now(),
            ]);
        }

        if (Produk::count() === 0) {
            Produk::create(['nama' => 'Roti Sobek Cokelat', 'harga' => 15000, 'jenis_penjualan' => 'ready', 'stok_ready' => 20, 'stok_minimum' => 5, 'deskripsi' => 'Roti sobek isi cokelat.']);
            Produk::create(['nama' => 'Bolu Pisang', 'harga' => 25000, 'jenis_penjualan' => 'ready', 'stok_ready' => 10, 'stok_minimum' => 3, 'deskripsi' => 'Bolu pisang lembut.']);
            Produk::create(['nama' => 'Kue Tart Ulang Tahun', 'harga' => 180000, 'jenis_penjualan' => 'po', 'deskripsi' => 'Tart ukuran 20 cm, pre-order.']);
            Produk::create(['nama' => 'Nastar Toples', 'harga' => 95000, 'jenis_penjualan' => 'po', 'deskripsi' => 'Nastar isi nanas, 500 gram.']);
        }

        if (PeriodePo::count() === 0) {
            PeriodePo::create([
                'user_id' => $admin->id,
                'nama' => 'PO Contoh',
                'tanggal_buka' => today()->subDay(),
                'tanggal_tutup' => today()->addDays(14),
                'kuota' => 20,
                'status' => 'buka',
            ]);
        }
    }
}
