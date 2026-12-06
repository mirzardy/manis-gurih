<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $q = Produk::where('aktif', true);

        $cari = trim((string) $request->query('q'));
        if ($cari !== '') {
            $q->where('nama', 'like', '%' . $cari . '%');
        }
        if (in_array($request->query('jenis'), ['ready', 'po'], true)) {
            $q->where('jenis_penjualan', $request->query('jenis'));
        }

        $produk = $q->orderBy('nama')->paginate(12)->withQueryString();

        return view('katalog.index', compact('produk'));
    }

    public function show(Produk $produk)
    {
        abort_unless($produk->aktif, 404);

        return view('katalog.show', compact('produk'));
    }
}
