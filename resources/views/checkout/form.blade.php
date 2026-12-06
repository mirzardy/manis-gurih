@extends('layouts.app')
@section('judul', 'Checkout')
@section('isi')
<h2>Checkout</h2>
<ul>
    @foreach ($item as $i)
        <li>{{ $i->produk->nama }} x {{ $i->jumlah }} = Rp {{ number_format($i->jumlah * $i->produk->harga, 0, ',', '.') }}</li>
    @endforeach
</ul>
<p><strong>Total: Rp {{ number_format($total, 0, ',', '.') }}</strong></p>

<form method="POST" action="{{ route('checkout.simpan') }}">
    @csrf
    @if ($adaPo)
        <p>Pesanan ini berisi {{ $jumlahKuePo }} kue pre-order = {{ $kuotaDibutuhkan }} kuota
            (1 kuota untuk setiap {{ config('toko.kue_per_kuota') }} kue).</p>
        <p>
            <label>Periode pre-order
                <select name="periode_po_id" required>
                    <option value="">-- pilih --</option>
                    @foreach ($periode as $p)
                        <option value="{{ $p->id }}" @selected(old('periode_po_id') == $p->id)>
                            {{ $p->nama }} (tutup {{ $p->tanggal_tutup->format('d/m/Y') }}, sisa kuota {{ $p->sisaKuota() }})
                        </option>
                    @endforeach
                </select>
            </label>
        </p>
        @if ($periode->isEmpty())
            <p>Tidak ada periode pre-order yang sedang dibuka dengan sisa kuota cukup ({{ $kuotaDibutuhkan }} kuota).
                Kurangi jumlah kue pre-order, hapus dari keranjang, atau coba lagi nanti.</p>
        @endif
    @endif
    <p><label>Tanggal ambil <input type="date" name="tanggal_ambil" value="{{ old('tanggal_ambil') }}" min="{{ $minTanggalAmbil->toDateString() }}" required></label></p>
    @if ($adaPo)
        <p>Pesanan pre-order butuh minimal {{ config('toko.min_hari_produksi') }} hari produksi: paling cepat diambil {{ $minTanggalAmbil->format('d/m/Y') }}.</p>
    @endif
    <p><label>Catatan (opsional) <input name="catatan" value="{{ old('catatan') }}" maxlength="255"></label></p>
    <button type="submit">Buat pesanan</button>
</form>
@endsection
