<?php

namespace App\Http\Controllers;

use App\Exceptions\BisnisException;
use App\Models\Pesanan;
use App\Services\PesananService;

class PesananController extends Controller
{
    public function index()
    {
        $pesanan = Pesanan::where('user_id', auth()->id())->latest()->paginate(10);

        return view('pesanan.index', compact('pesanan'));
    }

    public function show(Pesanan $pesanan)
    {
        $this->milik($pesanan);
        $pesanan->load(['detail.produk', 'transaksi', 'riwayat', 'periode']);

        return view('pesanan.show', compact('pesanan'));
    }

    public function batal(Pesanan $pesanan, PesananService $service)
    {
        $this->milik($pesanan);

        if ($pesanan->status !== Pesanan::MENUNGGU_PEMBAYARAN) {
            return back()->withErrors(['batal' => 'Hanya pesanan yang belum dibayar yang bisa dibatalkan sendiri.']);
        }

        try {
            $service->batalkan($pesanan, auth()->user(), 'Dibatalkan oleh pelanggan');
        } catch (BisnisException $e) {
            return back()->withErrors(['batal' => $e->getMessage()]);
        }

        return redirect()->route('pesanan.show', $pesanan)->with('status', 'Pesanan dibatalkan.');
    }

    private function milik(Pesanan $pesanan): void
    {
        abort_unless((int) $pesanan->user_id === (int) auth()->id(), 404);
    }
}
