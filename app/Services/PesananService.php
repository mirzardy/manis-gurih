<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\DetailPesanan;
use App\Models\Keranjang;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStatus;
use App\Models\RiwayatStok;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PesananService
{
    /**
     * Ubah isi keranjang menjadi pesanan. Semua dalam satu transaksi DB:
     * stok ready dikunci (lockForUpdate) agar dua pembeli tidak mengambil stok terakhir bersamaan.
     */
    public function buatDariKeranjang(User $user, array $data): Pesanan
    {
        return DB::transaction(function () use ($user, $data) {
            $items = Keranjang::where('user_id', $user->id)->get();
            if ($items->isEmpty()) {
                throw new BisnisException('Keranjang masih kosong.');
            }

            // kunci baris produk, urut id supaya tidak deadlock
            $produks = Produk::whereIn('id', $items->pluck('produk_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $adaPo = false;
            $jumlahKuePo = 0;
            $total = 0.0;
            $baris = [];

            foreach ($items as $it) {
                $p = $produks->get($it->produk_id);
                if (! $p || ! $p->aktif) {
                    throw new BisnisException('Ada produk di keranjang yang sudah tidak tersedia. Hapus dulu dari keranjang.');
                }
                if ($p->isReady()) {
                    if ($it->jumlah > $p->stok_ready) {
                        throw new BisnisException("Stok {$p->nama} tidak cukup (tersisa {$p->stok_ready}).");
                    }
                } else {
                    $adaPo = true;
                    $jumlahKuePo += $it->jumlah;
                }
                $subtotal = round($p->harga * $it->jumlah, 2);
                $total += $subtotal;
                $baris[] = [$p, $it->jumlah, $subtotal];
            }

            $periode = null;
            $kuotaDibutuhkan = PeriodePo::kuotaUntuk($jumlahKuePo);
            if ($adaPo) {
                // baris periode dikunci supaya dua checkout tidak memakai sisa kuota yang sama
                $periode = PeriodePo::lockForUpdate()->find($data['periode_po_id'] ?? 0);
                if (! $periode || ! $periode->terbuka()) {
                    throw new BisnisException('Pilih periode pre-order yang masih dibuka.');
                }
                $sisa = $periode->sisaKuota();
                if ($sisa <= 0) {
                    throw new BisnisException('Kuota periode pre-order ini sudah penuh.');
                }
                if ($kuotaDibutuhkan > $sisa) {
                    throw new BisnisException(
                        "Sisa kuota periode ini {$sisa}, pesananmu butuh {$kuotaDibutuhkan} kuota "
                        . "({$jumlahKuePo} kue pre-order). Kurangi jumlah atau pilih periode lain."
                    );
                }

                $hariProduksi = config('toko.min_hari_produksi');
                $palingCepat = today()->addDays($hariProduksi);
                if (Carbon::parse($data['tanggal_ambil'])->startOfDay()->lt($palingCepat)) {
                    throw new BisnisException(
                        "Pesanan pre-order butuh minimal {$hariProduksi} hari produksi; "
                        . 'tanggal ambil paling cepat ' . $palingCepat->format('d/m/Y') . '.'
                    );
                }
            }

            $pesanan = Pesanan::create([
                'kode_pesanan' => $this->kodeBaru(),
                'user_id' => $user->id,
                'periode_po_id' => $periode?->id,
                'tanggal_ambil' => $data['tanggal_ambil'],
                'total' => $total,
                'kuota_terpakai' => $kuotaDibutuhkan,
                'status' => Pesanan::MENUNGGU_PEMBAYARAN,
                'batas_bayar' => now()->addHours(config('toko.batas_bayar_jam')),
                'catatan' => $data['catatan'] ?? null,
                'dibuat_oleh_admin' => $user->isAdmin(),
            ]);

            foreach ($baris as [$p, $jumlah, $subtotal]) {
                DetailPesanan::create([
                    'pesanan_id' => $pesanan->id,
                    'produk_id' => $p->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $p->harga,
                    'subtotal' => $subtotal,
                ]);

                if ($p->isReady()) {
                    $p->decrement('stok_ready', $jumlah);
                    RiwayatStok::create([
                        'produk_id' => $p->id,
                        'jenis_perubahan' => 'keluar',
                        'jumlah' => $jumlah,
                        'keterangan' => "Pesanan {$pesanan->kode_pesanan}",
                    ]);
                }
            }

            Transaksi::create([
                'pesanan_id' => $pesanan->id,
                'jumlah_bayar' => $total,
                'status_bayar' => 'menunggu',
            ]);

            $this->catatRiwayat($pesanan, $user, Pesanan::MENUNGGU_PEMBAYARAN, 'Pesanan dibuat');

            Keranjang::where('user_id', $user->id)->delete();

            return $pesanan;
        });
    }

    /**
     * Batalkan pesanan dan kembalikan stok ready.
     * $statusAkhir: dibatalkan | kedaluwarsa. Aman dipanggil ulang (idempotent).
     */
    public function batalkan(Pesanan $pesanan, ?User $oleh, string $alasan, string $statusAkhir = Pesanan::DIBATALKAN): void
    {
        DB::transaction(function () use ($pesanan, $oleh, $alasan, $statusAkhir) {
            $p = Pesanan::with(['detail', 'transaksi'])->lockForUpdate()->findOrFail($pesanan->id);

            if (in_array($p->status, [Pesanan::DIBATALKAN, Pesanan::KEDALUWARSA], true)) {
                return;
            }
            if (! in_array($p->status, [Pesanan::MENUNGGU_PEMBAYARAN, Pesanan::MENUNGGU_VERIFIKASI, Pesanan::DIPROSES], true)) {
                throw new BisnisException('Pesanan dengan status ini tidak bisa dibatalkan.');
            }

            foreach ($p->detail as $d) {
                $produk = Produk::withTrashed()->lockForUpdate()->find($d->produk_id);
                if ($produk && $produk->isReady()) {
                    $produk->increment('stok_ready', $d->jumlah);
                    RiwayatStok::create([
                        'produk_id' => $produk->id,
                        'jenis_perubahan' => 'masuk',
                        'jumlah' => $d->jumlah,
                        'keterangan' => "Pembatalan pesanan {$p->kode_pesanan}",
                    ]);
                }
            }

            $sudahLunas = $p->transaksi && $p->transaksi->status_bayar === 'lunas';
            $p->update(['status' => $statusAkhir]);
            if ($p->transaksi && ! $sudahLunas) {
                $p->transaksi->update([
                    'status_bayar' => $statusAkhir === Pesanan::KEDALUWARSA ? 'kedaluwarsa' : 'dibatalkan',
                ]);
            }

            $this->catatRiwayat(
                $p, $oleh, $statusAkhir,
                $alasan . ($sudahLunas ? ' (pembayaran sudah lunas, refund diurus manual oleh admin)' : '')
            );
        });
    }

    public function catatRiwayat(Pesanan $p, ?User $oleh, string $status, ?string $keterangan = null): void
    {
        RiwayatStatus::create([
            'pesanan_id' => $p->id,
            'user_id' => $oleh?->id,
            'status' => $status,
            'keterangan' => $keterangan,
        ]);
    }

    private function kodeBaru(): string
    {
        do {
            $kode = 'MG-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (Pesanan::where('kode_pesanan', $kode)->exists());

        return $kode;
    }
}
