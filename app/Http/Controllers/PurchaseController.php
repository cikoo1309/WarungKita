<?php

namespace App\Http\Controllers;

use App\Enums\PaymentConfirmationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PurchaseStatus;
use App\Http\Requests\CancelPurchaseRequest;
use App\Http\Requests\ReversePurchasePaymentRequest;
use App\Http\Requests\StorePurchasePaymentRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\StockItem;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $purchases = Purchase::query()
            ->with(['supplier:id,name', 'user:id,name'])
            ->withSum([
                'payments as confirmed_paid_amount' => fn ($query) => $query
                    ->where('confirmation_status', PaymentConfirmationStatus::Confirmed),
            ], 'amount')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->orderByDesc('purchased_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'draft' => Purchase::query()->where('status', PurchaseStatus::Draft)->count(),
            'posted' => Purchase::query()->where('status', PurchaseStatus::Posted)->count(),
            'payable' => $this->payableTotal(),
        ];

        return view('purchases.index', compact('purchases', 'stats', 'search'));
    }

    public function create(Request $request): View
    {
        return view('purchases.create', [
            'suppliers' => $this->activeSuppliers(),
            'stockItems' => $this->purchaseableStockItems(),
            'defaultPurchasedAt' => now($this->businessTimezone())->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchases): RedirectResponse
    {
        $purchase = $purchases->createDraft($request->user(), $request->validated());

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', "Draf pembelian {$purchase->invoice_number} berhasil dibuat.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load([
            'supplier:id,name,phone',
            'user:id,name',
            'items.stockItem:id,name,base_unit,type',
            'payments' => fn ($query) => $query
                ->with(['user:id,name', 'confirmedBy:id,name', 'reversals.reversedBy:id,name'])
                ->orderByDesc('id'),
        ]);

        $paidAmount = '0.00';

        foreach ($purchase->payments as $payment) {
            if ($payment->confirmation_status === PaymentConfirmationStatus::Confirmed) {
                $paidAmount = bcadd($paidAmount, (string) $payment->amount, 2);
            }
        }

        $totalAmount = (string) $purchase->total_amount;
        $remainingAmount = bcsub($totalAmount, $paidAmount, 2);

        $paymentStatus = match (true) {
            bccomp($paidAmount, '0', 2) === 0 => 'unpaid',
            bccomp($remainingAmount, '0', 2) === 0 => 'paid',
            default => 'partially_paid',
        };

        return view('purchases.show', [
            'purchase' => $purchase,
            'paidAmount' => $paidAmount,
            'remainingAmount' => $remainingAmount,
            'paymentStatus' => $paymentStatus,
            'paymentEnabled' => (bool) config('dapurkita.features.supplier_payments'),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function edit(Purchase $purchase): View|RedirectResponse
    {
        if ($purchase->status !== PurchaseStatus::Draft) {
            return redirect()
                ->route('purchases.show', $purchase)
                ->with('error', 'Hanya pembelian berstatus draf yang dapat diubah.');
        }

        $purchase->load(['items.stockItem:id,name,base_unit']);

        return view('purchases.edit', [
            'purchase' => $purchase,
            'suppliers' => $this->activeSuppliers($purchase->supplier_id),
            'stockItems' => $this->purchaseableStockItems(),
        ]);
    }

    public function update(
        UpdatePurchaseRequest $request,
        Purchase $purchase,
        PurchaseService $purchases,
    ): RedirectResponse {
        $purchases->updateDraft($request->user(), $purchase, $request->validated());

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Draf pembelian berhasil diperbarui.');
    }

    public function post(
        Request $request,
        Purchase $purchase,
        PurchaseService $purchases,
    ): RedirectResponse {
        $purchases->post($request->user(), $purchase);

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->invoice_number} berhasil diposting.");
    }

    public function cancel(
        CancelPurchaseRequest $request,
        Purchase $purchase,
        PurchaseService $purchases,
    ): RedirectResponse {
        $purchases->cancel($request->user(), $purchase, $request->validated('reason'));

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->invoice_number} berhasil dibatalkan.");
    }

    public function storePayment(
        StorePurchasePaymentRequest $request,
        Purchase $purchase,
        PurchaseService $purchases,
    ): RedirectResponse {
        abort_unless((bool) config('dapurkita.features.supplier_payments'), 404);

        $purchases->addPayment(
            $request->user(),
            $purchase,
            $request->validated('amount'),
            PaymentMethod::from($request->validated('method')),
            $request->validated('paid_at'),
            $request->validated('reference_number'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Pembayaran supplier berhasil dicatat.');
    }

    public function reversePayment(
        ReversePurchasePaymentRequest $request,
        Purchase $purchase,
        PurchasePayment $payment,
        PurchaseService $purchases,
    ): RedirectResponse {
        abort_unless((bool) config('dapurkita.features.supplier_payments'), 404);

        $purchases->reversePayment(
            $request->user(),
            $purchase,
            $payment,
            $request->validated('reason'),
        );

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Pembayaran supplier berhasil dibalik.');
    }

    private function payableTotal(): string
    {
        $payable = '0.00';

        $purchases = Purchase::query()
            ->where('status', PurchaseStatus::Posted)
            ->withSum([
                'payments as confirmed_paid_amount' => fn ($query) => $query
                    ->where('confirmation_status', PaymentConfirmationStatus::Confirmed),
            ], 'amount')
            ->get(['id', 'total_amount']);

        foreach ($purchases as $purchase) {
            $paid = (string) ($purchase->confirmed_paid_amount ?? '0.00');
            $remaining = bcsub((string) $purchase->total_amount, $paid, 2);

            if (bccomp($remaining, '0', 2) > 0) {
                $payable = bcadd($payable, $remaining, 2);
            }
        }

        return $payable;
    }

    /**
     * @return Collection<int, Supplier>
     */
    private function activeSuppliers(?int $includeId = null): Collection
    {
        return Supplier::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);

                if ($includeId !== null) {
                    $query->orWhereKey($includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, StockItem>
     */
    private function purchaseableStockItems(): Collection
    {
        return StockItem::query()
            ->where('is_active', true)
            ->with(['units' => fn ($query) => $query
                ->where('is_active', true)
                ->orderByDesc('is_base_unit')
                ->orderBy('unit_label')])
            ->orderBy('name')
            ->get();
    }

    private function businessTimezone(): string
    {
        return (string) config('dapurkita.business_timezone');
    }
}
