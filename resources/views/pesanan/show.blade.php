@extends('layouts.app')
@section('judul', 'Pesanan ' . $pesanan->kode_pesanan)
@section('isi')
@php($trx = $pesanan->transaksi)
<h2>Pesanan {{ $pesanan->kode_pesanan }}</h2>
<p>Status: <strong>{{ $pesanan->labelStatus() }}</strong></p>
<p>Tanggal ambil: {{ $pesanan->tanggal_ambil->format('d/m/Y') }}
    @if ($pesanan->periode) | Periode PO: {{ $pesanan->periode->nama }} @endif
</p>
@if ($pesanan->catatan) <p>Catatan: {{ $pesanan->catatan }}</p> @endif

<table border="1" cellpadding="4">
    <tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr>
    @foreach ($pesanan->detail as $d)
        <tr>
            <td>{{ $d->produk->nama }}</td>
            <td>{{ $d->jumlah }}</td>
            <td>Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
            <td>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
        </tr>
    @endforeach
</table>
<p><strong>Total: Rp {{ number_format($pesanan->total, 0, ',', '.') }}</strong></p>

<h3>Pembayaran</h3>
<p>Status pembayaran: {{ str_replace('_', ' ', $trx->status_bayar) }}</p>
@if ($pesanan->status === 'menunggu_pembayaran')
    <p>Bayar sebelum: {{ $pesanan->batas_bayar->format('d/m/Y H:i') }}</p>
    <p><em>Pembayaran (Midtrans atau transfer manual) diaktifkan pada tahap 3.</em></p>
    <form method="POST" action="{{ route('pesanan.batal', $pesanan) }}">
        @csrf
        <button type="submit">Batalkan pesanan</button>
    </form>
@endif

<h3>Riwayat</h3>
<ul>
    @foreach ($pesanan->riwayat->sortByDesc('id') as $r)
        <li>{{ $r->created_at->format('d/m/Y H:i') }} - {{ str_replace('_', ' ', $r->status) }}
            @if ($r->keterangan) ({{ $r->keterangan }}) @endif
        </li>
    @endforeach
</ul>
<p><a href="{{ route('pesanan.index') }}">Kembali</a></p>
@endsection
