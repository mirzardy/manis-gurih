<?php

namespace App\Http\Controllers;

use App\Support\Wa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function edit()
    {
        return view('profil.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['no_hp' => Wa::nomor($request->input('no_hp'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^62[0-9]{8,13}$/', Rule::unique('users', 'no_hp')->ignore($user->id)],
            'alamat' => ['nullable', 'string', 'max:255'],
        ], [
            'no_hp.regex' => 'Nomor WhatsApp tidak valid (contoh: 081234567890).',
        ]);

        $user->update($data);

        return back()->with('status', 'Profil diperbarui.');
    }
}
