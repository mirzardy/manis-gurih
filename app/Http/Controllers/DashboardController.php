<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $dasar = Pesanan::where('user_id', $user->id);

        $ringkasan = [
            'menunggu_pembayaran' => (clone $dasar)->where('status', Pesanan::MENUNGGU_PEMBAYARAN)->count(),
            'diproses' => (clone $dasar)->whereIn('status', [Pesanan::MENUNGGU_VERIFIKASI, Pesanan::DIPROSES])->count(),
            'siap_diambil' => (clone $dasar)->where('status', Pesanan::SIAP_DIAMBIL)->count(),
            'selesai' => (clone $dasar)->where('status', Pesanan::SELESAI)->count(),
        ];
        $terbaru = (clone $dasar)->latest()->limit(5)->get();

        return view('dashboard.index', compact('user', 'ringkasan', 'terbaru'));
    }
}
