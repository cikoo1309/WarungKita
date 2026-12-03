<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('membuat admin tanpa password default', function () {
    $this->artisan('app:admin:create', [
        '--name' => 'Pemilik Warung',
        '--email' => 'pemilik@example.com',
    ])
        ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
        ->expectsQuestion('Konfirmasi password', 'rahasia123')
        ->assertSuccessful();

    $user = User::query()->where('email', 'pemilik@example.com')->firstOrFail();

    expect($user->isAdmin())->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();
});

it('menolak password yang tidak memenuhi syarat', function () {
    $this->artisan('app:admin:create', [
        '--name' => 'Pemilik Warung',
        '--email' => 'pemilik@example.com',
    ])
        ->expectsQuestion('Password (minimal 8 karakter)', 'pendek')
        ->expectsQuestion('Konfirmasi password', 'pendek')
        ->assertFailed();

    $this->assertDatabaseMissing('users', ['email' => 'pemilik@example.com']);
});
