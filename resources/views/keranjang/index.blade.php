@extends('layouts.app')
@section('judul', 'Keranjang')
@section('isi')
<h2>Keranjang</h2>
@if ($item->isEmpty())
    <p>Keranjang kosong. <a href="{{ route('katalog') }}">Lihat katalog</a></p>
@else
    <table border="1" cellpadding="4">
        <tr><th>Produk</th><th>Jenis</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr>
        @foreach ($item as $i)
            <tr>
                <td>{{ $i->produk->nama }}</td>
                <td>{{ $i->produk->isReady() ? 'Ready' : 'Pre-order' }}</td>
                <td>Rp {{ number_format($i->produk->harga, 0, ',', '.') }}</td>
                <td>
                    <form method="POST" action="{{ route('keranjang.ubah', $i) }}">
                        @csrf @method('PATCH')
                        <input type="number" name="jumlah" value="{{ $i->jumlah }}" min="1" max="999">
                        <button type="submit">Ubah</button>
                    </form>
                </td>
                <td>Rp {{ number_format($i->jumlah * $i->produk->harga, 0, ',', '.') }}</td>
                <td>
                    <form method="POST" action="{{ route('keranjang.hapus', $i) }}">
                        @csrf @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
    <p><strong>Total: Rp {{ number_format($total, 0, ',', '.') }}</strong></p>
    <p><a href="{{ route('checkout.form') }}">Lanjut ke checkout</a></p>
@endif
@endsection
