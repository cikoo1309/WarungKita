<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10);

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request, ActivityLogService $activityLog): RedirectResponse
    {
        $category = DB::transaction(function () use ($request, $activityLog): Category {
            $category = Category::create([
                'name' => $request->validated('name'),
                'sort_order' => $request->validated('sort_order', 0),
                'is_active' => true,
            ]);

            $activityLog->record(
                'category.created',
                "Kategori {$category->name} dibuat.",
                $request->user(),
                $category,
            );

            return $category;
        });

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $category, $activityLog): void {
            $category->update([
                'name' => $request->validated('name'),
                'sort_order' => $request->validated('sort_order', 0),
            ]);

            $activityLog->record(
                'category.updated',
                "Kategori {$category->name} diperbarui.",
                $request->user(),
                $category,
            );
        });

        return redirect()
            ->route('categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        Category $category,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $category, $activityLog): void {
            $category->update(['is_active' => ! $category->is_active]);

            $action = $category->is_active ? 'category.activated' : 'category.deactivated';
            $description = $category->is_active
                ? "Kategori {$category->name} diaktifkan."
                : "Kategori {$category->name} dinonaktifkan.";

            $activityLog->record($action, $description, $request->user(), $category);
        });

        return redirect()
            ->route('categories.index')
            ->with('success', 'Status kategori berhasil diperbarui.');
    }
}
