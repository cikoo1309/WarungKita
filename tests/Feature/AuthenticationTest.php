<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

it('menampilkan halaman login', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk');
});

it('mengalihkan tamu dari dashboard ke login', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

it('mengizinkan pengguna aktif masuk', function () {
    $user = User::factory()->admin()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('menolak password yang salah', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password-salah',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('menolak pengguna nonaktif', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('mengeluarkan pengguna', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('mengakhiri sesi pengguna yang dinonaktifkan', function () {
    $user = User::factory()->inactive()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('membatasi percobaan login', function () {
    $email = 'rate-limit@example.com';
    $key = $email.'|127.0.0.1';

    RateLimiter::clear($key);
    User::factory()->create(['email' => $email]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'password-salah',
        ])->assertRedirect();
    }

    $this->post(route('login.store'), [
        'email' => $email,
        'password' => 'password-salah',
    ])->assertStatus(429);
});

it('tidak menyediakan pendaftaran publik', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});
