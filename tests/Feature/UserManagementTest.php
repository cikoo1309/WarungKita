<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('membuat pengguna baru', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Kasir Baru',
            'email' => 'kasir@example.com',
            'role' => UserRole::Cashier->value,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'kasir@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Cashier)
        ->and($user->is_active)->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'user.created',
        'subject_id' => $user->id,
    ]);
});

it('menolak email pengguna yang sudah digunakan', function () {
    $admin = User::factory()->admin()->create();
    $existing = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => 'Duplikat',
            'email' => $existing->email,
            'role' => UserRole::Cashier->value,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertSessionHasErrors('email');
});

it('memperbarui role pengguna', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->cashier()->create();

    $this->actingAs($admin)
        ->put(route('users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => UserRole::Admin->value,
        ])
        ->assertRedirect(route('users.index'));

    expect($target->refresh()->role)->toBe(UserRole::Admin);
});

it('menolak admin menurunkan role akun sendiri', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::Cashier->value,
        ])
        ->assertSessionHasErrors('role');

    expect($admin->refresh()->role)->toBe(UserRole::Admin);
});

it('menolak admin menonaktifkan akun sendiri', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('users.status', $admin))
        ->assertSessionHasErrors('status');

    expect($admin->refresh()->is_active)->toBeTrue();
});

it('menghapus sesi pengguna yang dinonaktifkan', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->cashier()->create();

    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $target->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->patch(route('users.status', $target))
        ->assertRedirect(route('users.index'));

    expect($target->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
});
