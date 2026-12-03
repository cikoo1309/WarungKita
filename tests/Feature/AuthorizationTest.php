<?php

use App\Models\User;

it('mengizinkan admin membuka halaman admin', function (string $routeName) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route($routeName))
        ->assertOk();
})->with([
    'users.index',
    'users.create',
    'settings.edit',
    'activity-logs.index',
]);

it('menolak kasir membuka halaman admin', function (string $routeName) {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'users.index',
    'users.create',
    'settings.edit',
    'activity-logs.index',
]);

it('menampilkan dashboard kasir tanpa navigasi admin', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Total pengguna')
        ->assertDontSee(route('users.index'));
});

it('menampilkan daftar dan form edit pengguna', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->cashier()->create();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee($target->name)
        ->assertSee($target->email);

    $this->actingAs($admin)
        ->get(route('users.edit', $target))
        ->assertOk()
        ->assertSee($target->name);
});

it('menampilkan halaman lainnya', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('more'))
        ->assertOk()
        ->assertSee('Profil dan password')
        ->assertDontSee('Kelola pengguna');
});
