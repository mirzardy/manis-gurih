@extends('layouts.app')
@section('judul', 'Katalog')
@section('isi')
<h2>Katalog</h2>
<form method="GET" action="{{ route('katalog') }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari kue">
    <select name="jenis">
        <option value="">Semua</option>
        <option value="ready" @selected(request('jenis') === 'ready')>Ready stock</option>
        <option value="po" @selected(request('jenis') === 'po')>Pre-order</option>
    </select>
    <button type="submit">Cari</button>
</form>

@forelse ($produk as $p)
    <div>
        @if ($p->gambarUrl())
            <img src="{{ $p->gambarUrl() }}" alt="{{ $p->nama }}" width="120">
        @endif
        <h3><a href="{{ route('produk.show', $p) }}">{{ $p->nama }}</a></h3>
        <p>Rp {{ number_format($p->harga, 0, ',', '.') }} -
            @if ($p->isReady())
                Ready stock (sisa {{ $p->stok_ready }})
            @else
                Pre-order
            @endif
        </p>
        @if (! $p->isReady() || $p->stok_ready > 0)
            <form method="POST" action="{{ route('keranjang.tambah') }}">
                @csrf
                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                <input type="number" name="jumlah" value="1" min="1" max="999">
                <button type="submit">Tambah ke keranjang</button>
            </form>
        @else
            <p>Stok habis</p>
        @endif
    </div>
    <hr>
@empty
    <p>Belum ada produk.</p>
@endforelse

{{ $produk->links('partials.paginasi') }}
@endsection
