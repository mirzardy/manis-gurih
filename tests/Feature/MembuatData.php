<?php

namespace Tests\Feature;

use App\Models\Keranjang;
use App\Models\PeriodePo;
use App\Models\Produk;
use App\Models\User;

/** Pembuat data uji kecil supaya tiap tes ringkas. */
trait MembuatData
{
    protected function pelanggan(array $atribut = []): User
    {
        static $urut = 0;
        $urut++;

        return User::forceCreate(array_merge([
            'name' => "Pelanggan {$urut}",
            'email' => "pelanggan{$urut}@contoh.test",
            'password' => 'rahasia123',
            'role' => 'pelanggan',
            'no_hp' => '62812000' . str_pad((string) $urut, 5, '0', STR_PAD_LEFT),
        ], $atribut));
    }

    protected function admin(): User
    {
        return $this->pelanggan(['role' => 'admin']);
    }

    protected function produkReady(int $stok = 10, float $harga = 15000, array $atribut = []): Produk
    {
        return Produk::create(array_merge([
            'nama' => 'Roti Sobek',
            'harga' => $harga,
            'jenis_penjualan' => 'ready',
            'stok_ready' => $stok,
        ], $atribut));
    }

    protected function produkPo(float $harga = 180000, array $atribut = []): Produk
    {
        return Produk::create(array_merge([
            'nama' => 'Kue Tart',
            'harga' => $harga,
            'jenis_penjualan' => 'po',
        ], $atribut));
    }

    protected function periodePo(array $atribut = []): PeriodePo
    {
        return PeriodePo::create(array_merge([
            'user_id' => $this->admin()->id,
            'nama' => 'PO Lebaran',
            'tanggal_buka' => today()->subDay(),
            'tanggal_tutup' => today()->addDays(7),
            'kuota' => 5,
            'status' => 'buka',
        ], $atribut));
    }

    protected function isiKeranjang(User $user, Produk $produk, int $jumlah): Keranjang
    {
        return Keranjang::create(['user_id' => $user->id, 'produk_id' => $produk->id, 'jumlah' => $jumlah]);
    }
}
