<?php

use App\Models\Category;
use App\Models\User;

it('membuat kategori baru', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('categories.store'), [
            'name' => 'Makanan',
            'sort_order' => 2,
        ])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHasNoErrors();

    $category = Category::query()->where('name', 'Makanan')->firstOrFail();

    expect($category->sort_order)->toBe(2)
        ->and($category->is_active)->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'category.created',
        'subject_id' => $category->id,
    ]);
});

it('menolak nama kategori duplikat', function () {
    $admin = User::factory()->admin()->create();
    Category::factory()->create(['name' => 'Minuman']);

    $this->actingAs($admin)
        ->post(route('categories.store'), [
            'name' => 'Minuman',
        ])
        ->assertSessionHasErrors('name');
});

it('memperbarui kategori', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Makanan', 'sort_order' => 1]);

    $this->actingAs($admin)
        ->put(route('categories.update', $category), [
            'name' => 'Makanan Utama',
            'sort_order' => 5,
        ])
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->name)->toBe('Makanan Utama')
        ->and($category->sort_order)->toBe(5);
});

it('menonaktifkan dan mengaktifkan kategori', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->patch(route('categories.status', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('categories.status', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->is_active)->toBeTrue();
});
