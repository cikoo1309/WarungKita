<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $suppliers = Supplier::query()
            ->orderBy('name')
            ->paginate(10);

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request, ActivityLogService $activityLog): RedirectResponse
    {
        $supplier = DB::transaction(function () use ($request, $activityLog): Supplier {
            $supplier = Supplier::create([
                'name' => $request->validated('name'),
                'phone' => $request->validated('phone'),
                'address' => $request->validated('address'),
                'notes' => $request->validated('notes'),
                'is_active' => true,
            ]);

            $activityLog->record(
                'supplier.created',
                "Pemasok {$supplier->name} dibuat.",
                $request->user(),
                $supplier,
            );

            return $supplier;
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', "Pemasok {$supplier->name} berhasil ditambahkan.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(
        UpdateSupplierRequest $request,
        Supplier $supplier,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $supplier, $activityLog): void {
            $supplier->update([
                'name' => $request->validated('name'),
                'phone' => $request->validated('phone'),
                'address' => $request->validated('address'),
                'notes' => $request->validated('notes'),
            ]);

            $activityLog->record(
                'supplier.updated',
                "Pemasok {$supplier->name} diperbarui.",
                $request->user(),
                $supplier,
            );
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Pemasok berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        Supplier $supplier,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $supplier, $activityLog): void {
            $supplier->update(['is_active' => ! $supplier->is_active]);

            $action = $supplier->is_active ? 'supplier.activated' : 'supplier.deactivated';
            $description = $supplier->is_active
                ? "Pemasok {$supplier->name} diaktifkan."
                : "Pemasok {$supplier->name} dinonaktifkan.";

            $activityLog->record($action, $description, $request->user(), $supplier);
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Status pemasok berhasil diperbarui.');
    }
}
