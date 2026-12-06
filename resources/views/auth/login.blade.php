@extends('layouts.app')
@section('judul', 'Masuk')
@section('isi')
<h2>Masuk</h2>
<form method="POST" action="{{ route('login') }}">
    @csrf
    <p><label>Email <input type="email" name="email" value="{{ old('email') }}" required></label></p>
    <p><label>Password <input type="password" name="password" required></label></p>
    <p><label><input type="checkbox" name="ingat" value="1"> Ingat saya</label></p>
    <button type="submit">Masuk</button>
</form>
<p>Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>
@endsection
