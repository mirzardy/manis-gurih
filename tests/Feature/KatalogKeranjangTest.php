<?php

namespace Tests\Feature;

use App\Models\Keranjang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogKeranjangTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_katalog_bisa_dicari_dan_difilter(): void
    {
        $this->produkReady(atribut: ['nama' => 'Roti Sobek Cokelat']);
        $this->produkPo(atribut: ['nama' => 'Kue Tart Ulang Tahun']);
        $this->produkReady(atribut: ['nama' => 'Kue Nonaktif', 'aktif' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Roti Sobek Cokelat')->assertSee('Kue Tart Ulang Tahun')->assertDontSee('Kue Nonaktif');

        $this->get('/?q=roti')->assertOk()
            ->assertSee('Roti Sobek Cokelat')->assertDontSee('Kue Tart Ulang Tahun');

        $this->get('/?jenis=po')->assertOk()
            ->assertSee('Kue Tart Ulang Tahun')->assertDontSee('Roti Sobek Cokelat');
    }

    public function test_katalog_berhalaman_jika_produk_lebih_dari_12(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->produkReady(atribut: ['nama' => sprintf('Kue %02d', $i)]);
        }

        $this->get('/')->assertOk()->assertSee('Kue 12')->assertDontSee('Kue 13')->assertSee('Berikutnya');
        $this->get('/?page=2')->assertOk()->assertSee('Kue 13')->assertDontSee('Kue 12');
    }

    public function test_detail_produk_nonaktif_404(): void
    {
        $aktif = $this->produkReady();
        $nonaktif = $this->produkReady(atribut: ['aktif' => false]);

        $this->get(route('produk.show', $aktif))->assertOk()->assertSee($aktif->nama);
        $this->get(route('produk.show', $nonaktif))->assertNotFound();
    }

    public function test_tambah_ke_keranjang_dan_jumlah_digabung(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady(stok: 10);

        $this->actingAs($user)->post('/keranjang', ['produk_id' => $roti->id, 'jumlah' => 2])
            ->assertRedirect(route('keranjang.index'));
        $this->actingAs($user)->post('/keranjang', ['produk_id' => $roti->id, 'jumlah' => 3]);

        $this->assertSame(1, Keranjang::where('user_id', $user->id)->count());
        $this->assertSame(5, Keranjang::where('user_id', $user->id)->value('jumlah'));
        $this->actingAs($user)->get('/keranjang')->assertOk()->assertSee($roti->nama)->assertSee('75.000');
    }

    public function test_tambah_melebihi_stok_ditolak(): void
    {
        $user = $this->pelanggan();
        $roti = $this->produkReady(stok: 3);

        $this->actingAs($user)->from('/')->post('/keranjang', ['produk_id' => $roti->id, 'jumlah' => 4])
            ->assertRedirect('/')->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('keranjang', 0);
    }

    public function test_produk_pre_order_tidak_dibatasi_stok(): void
    {
        $user = $this->pelanggan();
        $tart = $this->produkPo();

        $this->actingAs($user)->post('/keranjang', ['produk_id' => $tart->id, 'jumlah' => 3])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('keranjang', ['user_id' => $user->id, 'produk_id' => $tart->id, 'jumlah' => 3]);
    }

    public function test_ubah_dan_hapus_item_keranjang(): void
    {
        $user = $this->pelanggan();
        $item = $this->isiKeranjang($user, $this->produkReady(stok: 10), 1);

        $this->actingAs($user)->from('/keranjang')->patch(route('keranjang.ubah', $item), ['jumlah' => 4])
            ->assertRedirect('/keranjang');
        $this->assertSame(4, $item->fresh()->jumlah);

        $this->actingAs($user)->from('/keranjang')->patch(route('keranjang.ubah', $item), ['jumlah' => 11])
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(4, $item->fresh()->jumlah);

        $this->actingAs($user)->from('/keranjang')->delete(route('keranjang.hapus', $item))
            ->assertRedirect('/keranjang');
        $this->assertModelMissing($item);
    }

    public function test_tidak_bisa_mengubah_keranjang_milik_orang_lain(): void
    {
        $pemilik = $this->pelanggan();
        $item = $this->isiKeranjang($pemilik, $this->produkReady(), 1);

        $lain = $this->pelanggan();
        $this->actingAs($lain)->patch(route('keranjang.ubah', $item), ['jumlah' => 2])->assertNotFound();
        $this->actingAs($lain)->delete(route('keranjang.hapus', $item))->assertNotFound();

        $this->assertSame(1, $item->fresh()->jumlah);
    }
}
