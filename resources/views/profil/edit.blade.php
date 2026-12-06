@extends('layouts.app')
@section('judul', 'Profil')
@section('isi')
<h2>Profil</h2>
<form method="POST" action="{{ route('profil.update') }}">
    @csrf @method('PUT')
    <p>Email: {{ $user->email }}</p>
    <p><label>Nama <input name="name" value="{{ old('name', $user->name) }}" required></label></p>
    <p><label>No. WhatsApp <input name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" required></label></p>
    <p><label>Alamat <input name="alamat" value="{{ old('alamat', $user->alamat) }}"></label></p>
    <button type="submit">Simpan</button>
</form>
@endsection
