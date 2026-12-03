<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with(['category', 'stockItem'])
            ->orderBy('name')
            ->paginate(10);

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = $this->activeCategories();

        return view('products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request, ProductService $products): RedirectResponse
    {
        $product = $products->create($request->user(), $request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        $product->load(['category', 'stockItem.units']);

        $categories = Category::query()
            ->where('is_active', true)
            ->orWhereKey($product->category_id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('products.edit', compact('product', 'categories'));
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        ProductService $products,
    ): RedirectResponse {
        $products->update($request->user(), $product, $request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        Product $product,
        ProductService $products,
    ): RedirectResponse {
        $products->toggleStatus($request->user(), $product);

        return redirect()
            ->route('products.index')
            ->with('success', 'Status produk berhasil diperbarui.');
    }

    /**
     * @return Collection<int, Category>
     */
    private function activeCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
