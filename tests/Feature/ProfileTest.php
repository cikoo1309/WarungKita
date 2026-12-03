<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('menampilkan profil tanpa hash password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->email)
        ->assertDontSee($user->password);
});

it('mengubah password dengan password saat ini yang benar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
        ->assertRedirect(route('profile.edit'));

    expect(Hash::check('password-baru-123', $user->refresh()->password))->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'user.password_updated',
        'user_id' => $user->id,
    ]);
});

it('menolak password saat ini yang salah', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password-salah',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});
