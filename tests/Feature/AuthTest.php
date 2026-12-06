<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_daftar_membuat_pelanggan_dan_menormalkan_nomor_wa(): void
    {
        $res = $this->post('/daftar', [
            'name' => 'Budi',
            'email' => 'budi@contoh.test',
            'no_hp' => '0812-3456-7890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $res->assertRedirect(route('dashboard'));
        $user = User::where('email', 'budi@contoh.test')->firstOrFail();
        $this->assertSame('6281234567890', $user->no_hp);
        $this->assertSame('pelanggan', $user->fresh()->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_daftar_tidak_bisa_menyisipkan_role_admin(): void
    {
        $this->post('/daftar', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'no_hp' => '081299998888',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('pelanggan', User::where('email', 'penyusup@contoh.test')->value('role'));
    }

    public function test_daftar_menolak_nomor_wa_yang_sudah_dipakai(): void
    {
        $this->pelanggan(['no_hp' => '6281234567890']);

        $this->from('/daftar')->post('/daftar', [
            'name' => 'Budi',
            'email' => 'budi2@contoh.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/daftar')->assertSessionHasErrors('no_hp');

        $this->assertGuest();
    }

    public function test_masuk_dengan_kredensial_benar(): void
    {
        $user = $this->pelanggan(['email' => 'ani@contoh.test']);

        $this->post('/login', ['email' => 'ani@contoh.test', 'password' => 'rahasia123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Halo, ' . $user->name);
    }

    public function test_masuk_dengan_password_salah_ditolak(): void
    {
        $this->pelanggan(['email' => 'ani@contoh.test']);

        $this->from('/login')->post('/login', ['email' => 'ani@contoh.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_keluar(): void
    {
        $this->actingAs($this->pelanggan())->post('/logout')->assertRedirect(route('katalog'));
        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_pelanggan(): void
    {
        foreach (['/dashboard', '/keranjang', '/checkout', '/pesanan', '/profil'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_profil_bisa_diubah(): void
    {
        $user = $this->pelanggan();

        $this->actingAs($user)->from('/profil')->put('/profil', [
            'name' => 'Nama Baru',
            'no_hp' => '+62 857 1111 2222',
            'alamat' => 'Jl. Kenanga 1',
        ])->assertRedirect('/profil')->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('6285711112222', $user->no_hp);
        $this->assertSame('Jl. Kenanga 1', $user->alamat);
    }
}
