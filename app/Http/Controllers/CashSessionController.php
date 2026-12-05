<?php

namespace App\Http\Controllers;

use App\Enums\CashSessionStatus;
use App\Http\Requests\CloseCashSessionRequest;
use App\Http\Requests\OpenCashSessionRequest;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PurchasePayment;
use App\Models\PurchasePaymentReversal;
use App\Services\CashSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function index(Request $request, CashSessionService $cashSessions): View
    {
        $this->ensureEnabled();

        $active = $cashSessions->active();
        $breakdown = $active === null ? null : $cashSessions->breakdown($active);

        $payments = $active === null
            ? collect()
            : Payment::query()
                ->with('sale:id,invoice_number')
                ->where('cash_session_id', $active->getKey())
                ->orderByDesc('id')
                ->get();

        $expenses = $active === null
            ? collect()
            : Expense::query()
                ->with('category:id,name')
                ->where('cash_session_id', $active->getKey())
                ->orderByDesc('id')
                ->get();

        $purchasePayments = $active === null
            ? collect()
            : PurchasePayment::query()
                ->with('purchase:id,invoice_number')
                ->where('cash_session_id', $active->getKey())
                ->orderByDesc('id')
                ->get();

        $reversals = $active === null
            ? collect()
            : PurchasePaymentReversal::query()
                ->with('payment.purchase:id,invoice_number')
                ->where('cash_session_id', $active->getKey())
                ->orderByDesc('id')
                ->get();

        $sessions = CashSession::query()
            ->with(['opener:id,name', 'closer:id,name'])
            ->where('status', CashSessionStatus::Closed)
            ->orderByDesc('closed_at')
            ->paginate(10)
            ->withQueryString();

        return view('cash-sessions.index', [
            'active' => $active,
            'breakdown' => $breakdown,
            'payments' => $payments,
            'expenses' => $expenses,
            'purchasePayments' => $purchasePayments,
            'reversals' => $reversals,
            'sessions' => $sessions,
            'defaultOpeningCash' => old('opening_cash', '0'),
            'defaultCountedCash' => $active === null ? '0' : $breakdown['expected'],
            'timezone' => (string) config('dapurkita.business_timezone'),
        ]);
    }

    public function store(OpenCashSessionRequest $request, CashSessionService $cashSessions): RedirectResponse
    {
        $this->ensureEnabled();

        $session = $cashSessions->open(
            $request->user(),
            $request->validated('opening_cash'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('cash-sessions.index')
            ->with('success', "Sesi kas #{$session->getKey()} dibuka.");
    }

    public function close(
        CloseCashSessionRequest $request,
        CashSession $cashSession,
        CashSessionService $cashSessions,
    ): RedirectResponse {
        $this->ensureEnabled();

        $cashSessions->close(
            $request->user(),
            $cashSession,
            $request->validated('counted_cash'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('cash-sessions.index')
            ->with('success', 'Sesi kas ditutup dan selisih dihitung.');
    }

    private function ensureEnabled(): void
    {
        abort_unless((bool) config('dapurkita.features.cash_sessions'), 404);
    }
}
