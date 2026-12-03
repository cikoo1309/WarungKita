<?php

use App\Models\User;

it('menampilkan ringkasan pengguna untuk admin', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Total pengguna')
        ->assertSee(route('users.index'));
});

it('menampilkan dashboard kasir tanpa data sensitif', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Akun kasir')
        ->assertDontSee('Total pengguna')
        ->assertDontSee('Admin aktif');
});
