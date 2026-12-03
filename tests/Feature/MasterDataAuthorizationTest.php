<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;

it('mengizinkan admin membuka halaman master data', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create();
    $supplier = Supplier::factory()->create();

    $routes = [
        route('categories.index'),
        route('categories.create'),
        route('categories.edit', $category),
        route('products.index'),
        route('products.create'),
        route('products.edit', $product),
        route('suppliers.index'),
        route('suppliers.create'),
        route('suppliers.edit', $supplier),
    ];

    foreach ($routes as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }
});

it('menolak kasir membuka halaman master data', function () {
    $cashier = User::factory()->cashier()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create();
    $supplier = Supplier::factory()->create();

    $routes = [
        route('categories.index'),
        route('categories.create'),
        route('categories.edit', $category),
        route('products.index'),
        route('products.create'),
        route('products.edit', $product),
        route('suppliers.index'),
        route('suppliers.create'),
        route('suppliers.edit', $supplier),
    ];

    foreach ($routes as $url) {
        $this->actingAs($cashier)->get($url)->assertForbidden();
    }
});

it('menolak kasir mengubah master data', function () {
    $cashier = User::factory()->cashier()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create();
    $supplier = Supplier::factory()->create();

    $this->actingAs($cashier)
        ->post(route('categories.store'), ['name' => 'Baru'])
        ->assertForbidden();

    $this->actingAs($cashier)
        ->patch(route('products.status', $product))
        ->assertForbidden();

    $this->actingAs($cashier)
        ->patch(route('suppliers.status', $supplier))
        ->assertForbidden();
});

it('mengalihkan tamu ke halaman masuk', function () {
    $this->get(route('products.index'))->assertRedirect(route('login'));
});
