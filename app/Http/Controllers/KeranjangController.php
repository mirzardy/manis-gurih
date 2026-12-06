<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function index()
    {
        $item = Keranjang::with('produk')->where('user_id', auth()->id())->get();
        $total = $item->sum(fn ($i) => $i->jumlah * $i->produk->harga);

        return view('keranjang.index', compact('item', 'total'));
    }

    public function tambah(Request $request)
    {
        $data = $request->validate([
            'produk_id' => ['required', 'integer'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $produk = Produk::where('aktif', true)->findOrFail($data['produk_id']);

        $item = Keranjang::firstOrNew(['user_id' => auth()->id(), 'produk_id' => $produk->id]);
        $baru = ($item->exists ? $item->jumlah : 0) + $data['jumlah'];

        if ($produk->isReady() && $baru > $produk->stok_ready) {
            return back()->withErrors(['jumlah' => "Stok {$produk->nama} tersisa {$produk->stok_ready}."]);
        }

        $item->jumlah = $baru;
        $item->save();

        return redirect()->route('keranjang.index')->with('status', 'Ditambahkan ke keranjang.');
    }

    public function ubah(Request $request, Keranjang $keranjang)
    {
        abort_unless((int) $keranjang->user_id === (int) auth()->id(), 404);

        $data = $request->validate(['jumlah' => ['required', 'integer', 'min:1', 'max:999']]);

        $produk = $keranjang->produk;
        if ($produk->isReady() && $data['jumlah'] > $produk->stok_ready) {
            return back()->withErrors(['jumlah' => "Stok {$produk->nama} tersisa {$produk->stok_ready}."]);
        }

        $keranjang->update(['jumlah' => $data['jumlah']]);

        return back()->with('status', 'Jumlah diperbarui.');
    }

    public function hapus(Keranjang $keranjang)
    {
        abort_unless((int) $keranjang->user_id === (int) auth()->id(), 404);
        $keranjang->delete();

        return back()->with('status', 'Item dihapus.');
    }
}
