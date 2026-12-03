<?php

use App\Models\Supplier;
use App\Models\User;

it('membuat pemasok baru', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('suppliers.store'), [
            'name' => 'Toko Sembako Makmur',
            'phone' => '08123456789',
            'address' => 'Jl. Pasar No. 1',
            'notes' => 'Kirim setiap pagi.',
        ])
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHasNoErrors();

    $supplier = Supplier::query()->where('name', 'Toko Sembako Makmur')->firstOrFail();

    expect($supplier->is_active)->toBeTrue()
        ->and($supplier->phone)->toBe('08123456789');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'supplier.created',
        'subject_id' => $supplier->id,
    ]);
});

it('memperbarui pemasok', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create(['name' => 'Pemasok Lama']);

    $this->actingAs($admin)
        ->put(route('suppliers.update', $supplier), [
            'name' => 'Pemasok Baru',
            'phone' => null,
            'address' => null,
            'notes' => 'Catatan baru.',
        ])
        ->assertRedirect(route('suppliers.index'));

    expect($supplier->refresh()->name)->toBe('Pemasok Baru')
        ->and($supplier->notes)->toBe('Catatan baru.');
});

it('menonaktifkan dan mengaktifkan pemasok', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();

    $this->actingAs($admin)
        ->patch(route('suppliers.status', $supplier))
        ->assertRedirect(route('suppliers.index'));

    expect($supplier->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('suppliers.status', $supplier))
        ->assertRedirect(route('suppliers.index'));

    expect($supplier->refresh()->is_active)->toBeTrue();
});
