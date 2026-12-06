@extends('layouts.app')
@section('judul', 'Daftar')
@section('isi')
<h2>Daftar</h2>
<form method="POST" action="{{ route('daftar') }}">
    @csrf
    <p><label>Nama <input name="name" value="{{ old('name') }}" required></label></p>
    <p><label>Email <input type="email" name="email" value="{{ old('email') }}" required></label></p>
    <p><label>No. WhatsApp <input name="no_hp" value="{{ old('no_hp') }}" placeholder="081234567890" required></label></p>
    <p><label>Password (min. 8, huruf dan angka) <input type="password" name="password" required></label></p>
    <p><label>Ulangi password <input type="password" name="password_confirmation" required></label></p>
    <button type="submit">Daftar</button>
</form>
@endsection
