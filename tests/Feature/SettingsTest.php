<?php

use App\Models\User;
use App\Services\SettingsService;

it('menyimpan pengaturan oleh admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'business_name' => 'Warung Ibu',
            'business_phone' => '08123456789',
            'business_address' => 'Jl. Melati No. 1',
            'business_timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
        ])
        ->assertRedirect(route('settings.edit'));

    expect(app(SettingsService::class)->get('business_name'))->toBe('Warung Ibu');

    $this->assertDatabaseHas('settings', [
        'key' => 'business_name',
        'value' => 'Warung Ibu',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'settings.updated',
    ]);

    $this->actingAs($admin)
        ->get(route('activity-logs.index'))
        ->assertOk()
        ->assertSee('Pengaturan dasar diperbarui.');
});

it('memvalidasi timezone dan mata uang', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'business_name' => 'Warung Ibu',
            'business_timezone' => 'Bukan/Timezone',
            'currency' => 'USD',
        ])
        ->assertSessionHasErrors(['business_timezone', 'currency']);
});

it('menolak kasir mengubah pengaturan', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->put(route('settings.update'), [
            'business_name' => 'Warung Ibu',
            'business_timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
        ])
        ->assertForbidden();
});
