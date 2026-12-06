<?php

namespace App\Http\Controllers;

use App\Exceptions\BisnisException;
use App\Models\Keranjang;
use App\Models\PeriodePo;
use App\Services\PesananService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function form()
    {
        $item = Keranjang::with('produk')->where('user_id', auth()->id())->get();
        if ($item->isEmpty()) {
            return redirect()->route('keranjang.index')->withErrors(['keranjang' => 'Keranjang masih kosong.']);
        }

        $total = $item->sum(fn ($i) => $i->jumlah * $i->produk->harga);
        $adaPo = $item->contains(fn ($i) => $i->produk->jenis_penjualan === 'po');
        $jumlahKuePo = (int) $item->filter(fn ($i) => $i->produk->jenis_penjualan === 'po')->sum('jumlah');
        $kuotaDibutuhkan = PeriodePo::kuotaUntuk($jumlahKuePo);

        // hanya periode terbuka yang sisa kuotanya cukup untuk pesanan ini
        $periode = collect();
        if ($adaPo) {
            $periode = PeriodePo::where('status', 'buka')
                ->whereDate('tanggal_buka', '<=', today())
                ->whereDate('tanggal_tutup', '>=', today())
                ->orderBy('tanggal_tutup')
                ->get()
                ->filter(fn ($p) => $p->sisaKuota() >= $kuotaDibutuhkan);
        }

        // pre-order butuh waktu produksi; ready stock boleh diambil hari ini
        $minTanggalAmbil = $adaPo ? today()->addDays(config('toko.min_hari_produksi')) : today();

        return view('checkout.form', compact('item', 'total', 'adaPo', 'periode', 'minTanggalAmbil', 'jumlahKuePo', 'kuotaDibutuhkan'));
    }

    public function simpan(Request $request, PesananService $service)
    {
        $data = $request->validate([
            'tanggal_ambil' => ['required', 'date', 'after_or_equal:today'],
            'periode_po_id' => ['nullable', 'integer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $pesanan = $service->buatDariKeranjang($request->user(), $data);
        } catch (BisnisException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('pesanan.show', $pesanan)->with('status', 'Pesanan berhasil dibuat.');
    }
}
