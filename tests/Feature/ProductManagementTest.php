<?php

use App\Enums\ProductTrackingMode;
use App\Enums\StockItemType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('membuat produk stok jadi beserta stock item dan satuan dasar', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'sku' => 'nasgor-01',
            'name' => 'Nasi Goreng',
            'description' => 'Nasi goreng rumahan.',
            'selling_price' => 15000,
            'stock_tracking_mode' => ProductTrackingMode::FinishedStock->value,
            'base_unit' => 'porsi',
            'minimum_stock' => 3,
            'is_available' => '1',
        ])
        ->assertRedirect(route('products.index'))
        ->assertSessionHasNoErrors();

    $product = Product::query()->where('name', 'Nasi Goreng')->firstOrFail();
    $stockItem = $product->stockItem;

    expect($product->sku)->toBe('NASGOR-01')
        ->and($product->stock_tracking_mode)->toBe(ProductTrackingMode::FinishedStock)
        ->and($stockItem)->not->toBeNull()
        ->and($stockItem->type)->toBe(StockItemType::Product)
        ->and($stockItem->base_unit)->toBe('porsi')
        ->and((float) $stockItem->minimum_stock)->toBe(3.0);

    $this->assertDatabaseHas('stock_item_units', [
        'stock_item_id' => $stockItem->id,
        'unit_code' => 'porsi',
        'is_base_unit' => true,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'product.created',
        'subject_id' => $product->id,
    ]);
});

it('membuat produk tanpa pelacakan stok tanpa stock item', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Air Mineral',
            'selling_price' => 5000,
            'stock_tracking_mode' => ProductTrackingMode::NotTracked->value,
            'is_available' => '1',
        ])
        ->assertRedirect(route('products.index'));

    expect(Product::query()->where('name', 'Air Mineral')->firstOrFail()->stock_item_id)->toBeNull();
});

it('mewajibkan satuan dasar untuk produk stok jadi', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Es Teh',
            'selling_price' => 4000,
            'stock_tracking_mode' => ProductTrackingMode::FinishedStock->value,
        ])
        ->assertSessionHasErrors('base_unit');

    $this->assertDatabaseCount('products', 0);
});

it('menolak kategori nonaktif untuk produk baru', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->inactive()->create();

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Produk Baru',
            'selling_price' => 10000,
            'stock_tracking_mode' => ProductTrackingMode::NotTracked->value,
            'is_available' => '1',
        ])
        ->assertSessionHasErrors('category_id');
});

it('menolak SKU duplikat', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    Product::factory()->for($category)->create(['sku' => 'SAMA-01', 'stock_item_id' => null]);

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'sku' => 'sama-01',
            'name' => 'Produk Lain',
            'selling_price' => 10000,
            'stock_tracking_mode' => ProductTrackingMode::NotTracked->value,
            'is_available' => '1',
        ])
        ->assertSessionHasErrors('sku');
});

it('menyinkronkan stock item saat produk diperbarui', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->finishedStock()->for($category)->create(['name' => 'Nama Lama']);

    $this->actingAs($admin)
        ->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Nama Baru',
            'selling_price' => 20000,
            'stock_tracking_mode' => ProductTrackingMode::FinishedStock->value,
            'base_unit' => 'porsi',
            'minimum_stock' => 4,
            'is_available' => '1',
        ])
        ->assertRedirect(route('products.index'));

    $stockItem = $product->refresh()->stockItem;

    expect($product->name)->toBe('Nama Baru')
        ->and($stockItem->name)->toBe('Nama Baru')
        ->and($stockItem->base_unit)->toBe('porsi')
        ->and((float) $stockItem->minimum_stock)->toBe(4.0)
        ->and($stockItem->units()->where('is_base_unit', true)->value('unit_code'))->toBe('porsi');
});

it('mengarsipkan produk tanpa menghapus data', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)
        ->patch(route('products.status', $product))
        ->assertRedirect(route('products.index'));

    expect($product->refresh()->is_active)->toBeFalse()
        ->and($product->is_available)->toBeFalse();

    $this->assertDatabaseHas('products', ['id' => $product->id]);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'product.archived',
        'subject_id' => $product->id,
    ]);
});

it('menyimpan gambar produk secara opsional', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Produk Bergambar',
            'selling_price' => 12000,
            'stock_tracking_mode' => ProductTrackingMode::NotTracked->value,
            'image' => UploadedFile::fake()->image('produk.jpg'),
            'is_available' => '1',
        ])
        ->assertRedirect(route('products.index'));

    $product = Product::query()->where('name', 'Produk Bergambar')->firstOrFail();

    expect($product->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($product->image_path);
});
