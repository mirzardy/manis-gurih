<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Wa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function formLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($kredensial, $request->boolean('ingat'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function formDaftar()
    {
        return view('auth.daftar');
    }

    public function daftar(Request $request)
    {
        // normalkan nomor HP ke 62xxxx sebelum divalidasi
        $request->merge(['no_hp' => Wa::nomor($request->input('no_hp'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'no_hp' => ['required', 'regex:/^62[0-9]{8,13}$/', 'unique:users,no_hp'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'no_hp.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
            'no_hp.unique' => 'Nomor WhatsApp sudah terdaftar.',
        ]);

        $user = User::create($data);   // role otomatis "pelanggan"
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Pendaftaran berhasil.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('katalog');
    }
}
