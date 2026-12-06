<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Manis Gurih')</title>
</head>
<body>
<h1>{{ config('toko.nama') }}</h1>
<nav>
    <a href="{{ route('katalog') }}">Katalog</a>
    @auth
        | <a href="{{ route('dashboard') }}">Dashboard</a>
        | <a href="{{ route('keranjang.index') }}">Keranjang</a>
        | <a href="{{ route('pesanan.index') }}">Pesanan Saya</a>
        | <a href="{{ route('profil.edit') }}">Profil</a>
        | <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Keluar ({{ auth()->user()->name }})</button></form>
    @else
        | <a href="{{ route('login') }}">Masuk</a>
        | <a href="{{ route('daftar') }}">Daftar</a>
    @endauth
</nav>
<hr>
@include('partials.pesan')
@yield('isi')
</body>
</html>
