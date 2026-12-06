<?php

namespace Tests\Feature;

use App\Models\PeriodePo;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_checkout_kosong_diarahkan_ke_keranjang(): void
    {
        $this->actingAs($this->pelanggan())->get('/checkout')->assertRedirect(route('keranjang.index'));
    }

    public function test_checkout_ready_stock_memotong_stok_dan_mencatat_semua_tabel(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady(stok: 10, harga: 15000);
        $this->isiKeranjang($user, $roti, 3);

        $this->actingAs($user)->get('/checkout')->assertOk()->assertDontSee('Periode pre-order');

        $res = $this->actingAs($user)->post('/checkout', [
            'tanggal_ambil' => today()->addDay()->toDateString(),
            'catatan' => 'Tanpa kacang',
        ]);

        $pesanan = Pesanan::firstOrFail();
        $res->assertRedirect(route('pesanan.show', $pesanan));

        $this->assertSame(7, $roti->fresh()->stok_ready);
        $this->assertSame(Pesanan::MENUNGGU_PEMBAYARAN, $pesanan->status);
        $this->assertNull($pesanan->periode_po_id);
        $this->assertEquals(45000, $pesanan->total);
        $this->assertFalse($pesanan->dibuat_oleh_admin);
        $this->assertDatabaseHas('detail_pesanan', [
            'pesanan_id' => $pesanan->id, 'produk_id' => $roti->id, 'jumlah' => 3,
            'harga_satuan' => 15000, 'subtotal' => 45000,
        ]);
        $this->assertDatabaseHas('transaksi', ['pesanan_id' => $pesanan->id, 'jumlah_bayar' => 45000, 'status_bayar' => 'menunggu']);
        $this->assertDatabaseHas('riwayat_status', ['pesanan_id' => $pesanan->id, 'status' => Pesanan::MENUNGGU_PEMBAYARAN, 'user_id' => $user->id]);
        $this->assertDatabaseHas('riwayat_stok', ['produk_id' => $roti->id, 'jenis_perubahan' => 'keluar', 'jumlah' => 3]);
        $this->assertDatabaseCount('keranjang', 0);

        $this->actingAs($user)->get(route('pesanan.show', $pesanan))
            ->assertOk()->assertSee($pesanan->kode_pesanan)->assertSee('menunggu pembayaran');
    }

    public function test_harga_disalin_sehingga_perubahan_harga_tidak_mengubah_pesanan(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady(stok: 10, harga: 15000);
        $this->isiKeranjang($user, $roti, 2);

        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->toDateString()]);
        $roti->update(['harga' => 99000]);

        $this->assertDatabaseHas('detail_pesanan', ['produk_id' => $roti->id, 'harga_satuan' => 15000, 'subtotal' => 30000]);
    }

    public function test_checkout_pre_order_wajib_memilih_periode(): void
    {
        $user = $this->pelanggan();
        $this->periodePo();
        $this->isiKeranjang($user, $this->produkPo(), 1);

        $this->actingAs($user)->get('/checkout')->assertOk()->assertSee('Periode pre-order')->assertSee('PO Lebaran');

        $this->actingAs($user)->from('/checkout')->post('/checkout', ['tanggal_ambil' => today()->addDays(8)->toDateString()])
            ->assertRedirect('/checkout')->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('keranjang', 1);
    }

    public function test_checkout_pre_order_berhasil_dengan_periode_terbuka(): void
    {
        $user = $this->pelanggan();
        $periode = $this->periodePo();
        $tart = $this->produkPo(harga: 180000);
        $roti = $this->produkReady(stok: 5, harga: 15000);
        $this->isiKeranjang($user, $tart, 1);
        $this->isiKeranjang($user, $roti, 2);

        $this->actingAs($user)->post('/checkout', [
            'periode_po_id' => $periode->id,
            'tanggal_ambil' => today()->addDays(8)->toDateString(),
        ])->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame($periode->id, $pesanan->periode_po_id);
        $this->assertEquals(210000, $pesanan->total);
        $this->assertSame(3, $roti->fresh()->stok_ready);   // bagian ready tetap dipotong
        $this->assertSame(0, $tart->fresh()->stok_ready);   // PO tidak menyentuh stok
        $this->assertDatabaseMissing('riwayat_stok', ['produk_id' => $tart->id]);
        $this->assertSame(1, $periode->terpakai());
    }

    public function test_pre_order_butuh_minimal_2_hari_produksi(): void
    {
        $user = $this->pelanggan();
        $periode = $this->periodePo();
        $this->isiKeranjang($user, $this->produkPo(), 1);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee('min="' . today()->addDays(2)->toDateString() . '"', false)
            ->assertSee('paling cepat diambil ' . today()->addDays(2)->format('d/m/Y'));

        foreach ([today(), today()->addDay()] as $terlaluCepat) {
            $this->actingAs($user)->from('/checkout')->post('/checkout', [
                'periode_po_id' => $periode->id,
                'tanggal_ambil' => $terlaluCepat->toDateString(),
            ])->assertSessionHasErrors(['checkout' => 'Pesanan pre-order butuh minimal 2 hari produksi; '
                . 'tanggal ambil paling cepat ' . today()->addDays(2)->format('d/m/Y') . '.']);
        }
        $this->assertDatabaseCount('pesanan', 0);

        // lusa boleh
        $this->actingAs($user)->post('/checkout', [
            'periode_po_id' => $periode->id,
            'tanggal_ambil' => today()->addDays(2)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_campuran_ready_dan_pre_order_ikut_aturan_hari_produksi(): void
    {
        $user = $this->pelanggan();
        $periode = $this->periodePo();
        $roti = $this->produkReady(stok: 5);
        $this->isiKeranjang($user, $roti, 1);
        $this->isiKeranjang($user, $this->produkPo(), 1);

        $this->actingAs($user)->post('/checkout', [
            'periode_po_id' => $periode->id,
            'tanggal_ambil' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertSame(5, $roti->fresh()->stok_ready);   // stok tidak terpotong karena transaksi dibatalkan
    }

    public function test_ready_stock_saja_boleh_diambil_hari_ini(): void
    {
        $user = $this->pelanggan();
        $this->isiKeranjang($user, $this->produkReady(), 1);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee('min="' . today()->toDateString() . '"', false)
            ->assertDontSee('hari produksi');

        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_checkout_pre_order_ditolak_jika_periode_tutup_atau_belum_buka(): void
    {
        $user = $this->pelanggan();
        $tutup = $this->periodePo(['status' => 'tutup']);
        $lewat = $this->periodePo(['tanggal_buka' => today()->subDays(10), 'tanggal_tutup' => today()->subDay()]);
        $belum = $this->periodePo(['tanggal_buka' => today()->addDay(), 'tanggal_tutup' => today()->addDays(5)]);
        $this->isiKeranjang($user, $this->produkPo(), 1);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee('Tidak ada periode pre-order yang sedang dibuka');

        foreach ([$tutup, $lewat, $belum] as $periode) {
            $this->actingAs($user)->from('/checkout')->post('/checkout', [
                'periode_po_id' => $periode->id,
                'tanggal_ambil' => today()->addDays(8)->toDateString(),
            ])->assertSessionHasErrors('checkout');
        }

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_checkout_pre_order_ditolak_jika_kuota_penuh(): void
    {
        $periode = $this->periodePo(['kuota' => 1]);
        $tart = $this->produkPo();

        $pertama = $this->pelanggan();
        $this->isiKeranjang($pertama, $tart, 1);
        $this->actingAs($pertama)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(8)->toDateString(),
        ])->assertSessionHasNoErrors();

        $kedua = $this->pelanggan();
        $this->isiKeranjang($kedua, $tart, 1);
        $this->actingAs($kedua)->get('/checkout')->assertOk()->assertDontSee('PO Lebaran');
        $this->actingAs($kedua)->from('/checkout')->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(8)->toDateString(),
        ])->assertSessionHasErrors(['checkout' => 'Kuota periode pre-order ini sudah penuh.']);

        $this->assertSame(1, Pesanan::count());
    }

    public function test_rumus_kuota_tiap_10_kue_pre_order_dihitung_1(): void
    {
        $this->assertSame(0, PeriodePo::kuotaUntuk(0));    // hanya ready stock
        $this->assertSame(1, PeriodePo::kuotaUntuk(1));
        $this->assertSame(1, PeriodePo::kuotaUntuk(10));
        $this->assertSame(2, PeriodePo::kuotaUntuk(11));
        $this->assertSame(2, PeriodePo::kuotaUntuk(20));
        $this->assertSame(3, PeriodePo::kuotaUntuk(21));
    }

    /** @return array<string, array{int, int}> */
    public static function jumlahKue(): array
    {
        return ['1 kue' => [1, 1], '10 kue' => [10, 1], '11 kue' => [11, 2], '20 kue' => [20, 2]];
    }

    #[DataProvider('jumlahKue')]
    public function test_kuota_terpakai_disimpan_di_pesanan(int $kue, int $kuota): void
    {
        $user = $this->pelanggan();
        $periode = $this->periodePo(['kuota' => 5]);
        $this->isiKeranjang($user, $this->produkPo(), $kue);

        $this->actingAs($user)->get('/checkout')->assertOk()
            ->assertSee("{$kue} kue pre-order = {$kuota} kuota");
        $this->actingAs($user)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame($kuota, Pesanan::firstOrFail()->kuota_terpakai);
        $this->assertSame($kuota, $periode->terpakai());
        $this->assertSame(5 - $kuota, $periode->sisaKuota());
    }

    public function test_kue_ready_stock_tidak_dihitung_kuota(): void
    {
        $user = $this->pelanggan();
        $periode = $this->periodePo();
        $this->isiKeranjang($user, $this->produkPo(), 2);
        $this->isiKeranjang($user, $this->produkReady(stok: 20), 15);

        $this->actingAs($user)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Pesanan::firstOrFail()->kuota_terpakai);
    }

    public function test_pesanan_ready_stock_saja_tidak_memakai_kuota(): void
    {
        $user = $this->pelanggan();
        $this->isiKeranjang($user, $this->produkReady(stok: 50), 25);

        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(0, $pesanan->kuota_terpakai);
        $this->assertNull($pesanan->periode_po_id);
    }

    public function test_pesanan_ditolak_jika_sisa_kuota_kurang_dari_kebutuhan(): void
    {
        $periode = $this->periodePo(['kuota' => 3]);
        $tart = $this->produkPo();

        $pertama = $this->pelanggan();
        $this->isiKeranjang($pertama, $tart, 20);   // 2 kuota, sisa 1
        $this->actingAs($pertama)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $kedua = $this->pelanggan();
        $item = $this->isiKeranjang($kedua, $tart, 15);   // butuh 2, sisa 1
        $this->actingAs($kedua)->get('/checkout')->assertOk()
            ->assertDontSee('PO Lebaran')->assertSee('sisa kuota cukup (2 kuota)');
        $this->actingAs($kedua)->from('/checkout')->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasErrors(['checkout' => 'Sisa kuota periode ini 1, pesananmu butuh 2 kuota '
            . '(15 kue pre-order). Kurangi jumlah atau pilih periode lain.']);
        $this->assertSame(1, Pesanan::count());

        // dikurangi jadi 10 kue (1 kuota) -> muat
        $item->update(['jumlah' => 10]);
        $this->actingAs($kedua)->get('/checkout')->assertSee('PO Lebaran (tutup');
        $this->actingAs($kedua)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, $periode->sisaKuota());
    }

    public function test_kuota_kembali_setelah_pesanan_dibatalkan(): void
    {
        $periode = $this->periodePo(['kuota' => 1]);
        $tart = $this->produkPo();

        $pertama = $this->pelanggan();
        $this->isiKeranjang($pertama, $tart, 1);
        $this->actingAs($pertama)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(8)->toDateString(),
        ]);
        $this->actingAs($pertama)->post(route('pesanan.batal', Pesanan::firstOrFail()));

        $kedua = $this->pelanggan();
        $this->isiKeranjang($kedua, $tart, 1);
        $this->actingAs($kedua)->post('/checkout', [
            'periode_po_id' => $periode->id, 'tanggal_ambil' => today()->addDays(8)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Pesanan::count());
    }

    public function test_stok_kurang_saat_checkout_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady(stok: 5);
        $bolu = $this->produkReady(stok: 5, atribut: ['nama' => 'Bolu Pisang']);
        $this->isiKeranjang($user, $roti, 2);
        $this->isiKeranjang($user, $bolu, 4);

        // stok bolu berkurang setelah masuk keranjang (dibeli orang lain)
        $bolu->update(['stok_ready' => 3]);

        $this->actingAs($user)->from('/checkout')->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['checkout' => 'Stok Bolu Pisang tidak cukup (tersisa 3).']);

        $this->assertSame(5, $roti->fresh()->stok_ready);   // tidak ada potongan sebagian
        $this->assertSame(3, $bolu->fresh()->stok_ready);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('riwayat_stok', 0);
        $this->assertDatabaseCount('keranjang', 2);
    }

    public function test_produk_yang_dinonaktifkan_di_keranjang_menggagalkan_checkout(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady();
        $this->isiKeranjang($user, $roti, 1);
        $roti->update(['aktif' => false]);

        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_tanggal_ambil_tidak_boleh_lampau(): void
    {
        $user = $this->pelanggan();
        $this->isiKeranjang($user, $this->produkReady(), 1);

        $this->actingAs($user)->post('/checkout', ['tanggal_ambil' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors('tanggal_ambil');
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_pesanan_admin_ditandai_dibuat_oleh_admin(): void
    {
        $admin = $this->admin();
        $this->isiKeranjang($admin, $this->produkReady(), 1);

        $this->actingAs($admin)->post('/checkout', ['tanggal_ambil' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Pesanan::firstOrFail()->dibuat_oleh_admin);
    }
}
