@extends('layouts.app')
@section('judul', 'Dashboard')
@section('isi')
<h2>Halo, {{ $user->name }}</h2>

<h3>Ringkasan pesanan</h3>
<ul>
    <li>Menunggu pembayaran: {{ $ringkasan['menunggu_pembayaran'] }}</li>
    <li>Sedang diproses: {{ $ringkasan['diproses'] }}</li>
    <li>Siap diambil: {{ $ringkasan['siap_diambil'] }}</li>
    <li>Selesai: {{ $ringkasan['selesai'] }}</li>
</ul>

<h3>Pesanan terbaru</h3>
@forelse ($terbaru as $p)
    <p>
        <a href="{{ route('pesanan.show', $p) }}">{{ $p->kode_pesanan }}</a>
        - {{ $p->created_at->format('d/m/Y H:i') }}
        - Rp {{ number_format($p->total, 0, ',', '.') }}
        - {{ $p->labelStatus() }}
    </p>
@empty
    <p>Belum ada pesanan. <a href="{{ route('katalog') }}">Mulai belanja</a></p>
@endforelse
@if ($terbaru->isNotEmpty())
    <p><a href="{{ route('pesanan.index') }}">Lihat semua pesanan</a></p>
@endif

<h3>Data akun</h3>
<p>Email: {{ $user->email }}<br>
   WhatsApp: {{ $user->no_hp }}<br>
   Alamat: {{ $user->alamat ?: '-' }}</p>
<p><a href="{{ route('profil.edit') }}">Ubah profil</a></p>
@endsection
