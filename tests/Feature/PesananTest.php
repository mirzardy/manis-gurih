<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function buatPesanan(User $user, int $jumlah = 3, int $stok = 10): Pesanan
    {
        $roti = $this->produkReady(stok: $stok);
        $this->isiKeranjang($user, $roti, $jumlah);
        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        return Pesanan::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_batalkan_pesanan_mengembalikan_stok(): void
    {
        $user = $this->pelanggan();
        $pesanan = $this->buatPesanan($user, jumlah: 3, stok: 10);
        $produk = $pesanan->detail()->firstOrFail()->produk;
        $this->assertSame(7, $produk->fresh()->stok_ready);

        $this->actingAs($user)->post(route('pesanan.batal', $pesanan))
            ->assertRedirect(route('pesanan.show', $pesanan));

        $pesanan->refresh();
        $this->assertSame(Pesanan::DIBATALKAN, $pesanan->status);
        $this->assertSame(10, $produk->fresh()->stok_ready);
        $this->assertSame('dibatalkan', $pesanan->transaksi->status_bayar);
        $this->assertDatabaseHas('riwayat_stok', ['produk_id' => $produk->id, 'jenis_perubahan' => 'masuk', 'jumlah' => 3]);
        $this->assertDatabaseHas('riwayat_status', ['pesanan_id' => $pesanan->id, 'status' => Pesanan::DIBATALKAN]);

        $this->actingAs($user)->get(route('pesanan.show', $pesanan))->assertOk()
            ->assertSee('dibatalkan')->assertDontSee('Batalkan pesanan');
    }

    public function test_batal_dua_kali_tidak_menggandakan_stok(): void
    {
        $user = $this->pelanggan();
        $pesanan = $this->buatPesanan($user, jumlah: 3, stok: 10);
        $produk = $pesanan->detail()->firstOrFail()->produk;

        $this->actingAs($user)->post(route('pesanan.batal', $pesanan));
        $this->actingAs($user)->post(route('pesanan.batal', $pesanan))->assertSessionHasErrors('batal');

        $this->assertSame(10, $produk->fresh()->stok_ready);
    }

    public function test_pesanan_yang_sudah_diproses_tidak_bisa_dibatalkan_pelanggan(): void
    {
        $user = $this->pelanggan();
        $pesanan = $this->buatPesanan($user);
        $pesanan->update(['status' => Pesanan::DIPROSES]);

        $this->actingAs($user)->post(route('pesanan.batal', $pesanan))->assertSessionHasErrors('batal');
        $this->assertSame(Pesanan::DIPROSES, $pesanan->fresh()->status);
    }

    public function test_pelanggan_tidak_bisa_membuka_atau_membatalkan_pesanan_orang_lain(): void
    {
        $pemilik = $this->pelanggan();
        $pesanan = $this->buatPesanan($pemilik);

        $lain = $this->pelanggan();
        $this->actingAs($lain)->get(route('pesanan.show', $pesanan))->assertNotFound();
        $this->actingAs($lain)->post(route('pesanan.batal', $pesanan))->assertNotFound();
        $this->actingAs($lain)->get('/pesanan')->assertOk()->assertDontSee($pesanan->kode_pesanan);

        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);
    }

    public function test_daftar_pesanan_dan_ringkasan_dashboard(): void
    {
        $user = $this->pelanggan();
        $a = $this->buatPesanan($user);
        $b = $this->buatPesanan($user);
        $b->update(['status' => Pesanan::SELESAI]);

        $this->actingAs($user)->get('/pesanan')->assertOk()
            ->assertSee($a->kode_pesanan)->assertSee($b->kode_pesanan);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Menunggu pembayaran: 1')
            ->assertSee('Selesai: 1')
            ->assertSee($a->kode_pesanan);
    }
}
