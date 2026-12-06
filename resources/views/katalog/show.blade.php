@extends('layouts.app')
@section('judul', $produk->nama)
@section('isi')
<h2>{{ $produk->nama }}</h2>
@if ($produk->gambarUrl())
    <img src="{{ $produk->gambarUrl() }}" alt="{{ $produk->nama }}" width="300">
@endif
<p>Rp {{ number_format($produk->harga, 0, ',', '.') }}</p>
<p>
    @if ($produk->isReady())
        Ready stock (sisa {{ $produk->stok_ready }})
    @else
        Pre-order (pilih periode saat checkout)
    @endif
</p>
<p>{{ $produk->deskripsi }}</p>
@if (! $produk->isReady() || $produk->stok_ready > 0)
    <form method="POST" action="{{ route('keranjang.tambah') }}">
        @csrf
        <input type="hidden" name="produk_id" value="{{ $produk->id }}">
        <input type="number" name="jumlah" value="1" min="1" max="999">
        <button type="submit">Tambah ke keranjang</button>
    </form>
@else
    <p>Stok habis</p>
@endif
<p><a href="{{ route('katalog') }}">Kembali ke katalog</a></p>
@endsection
