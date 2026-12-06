@extends('layouts.app')
@section('judul', 'Pesanan Saya')
@section('isi')
<h2>Pesanan Saya</h2>
@forelse ($pesanan as $p)
    <p>
        <a href="{{ route('pesanan.show', $p) }}">{{ $p->kode_pesanan }}</a>
        - {{ $p->created_at->format('d/m/Y H:i') }}
        - Rp {{ number_format($p->total, 0, ',', '.') }}
        - {{ $p->labelStatus() }}
    </p>
@empty
    <p>Belum ada pesanan.</p>
@endforelse
{{ $pesanan->links('partials.paginasi') }}
@endsection
