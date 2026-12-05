<?php

namespace App\Http\Controllers;

use App\Services\FinanceService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function sales(Request $request, ReportService $reports): View
    {
        [$from, $to, $preset] = $this->period($request);

        return view('reports.sales', [
            'report' => $reports->sales($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'preset' => $preset,
        ]);
    }

    public function inventory(ReportService $reports): View
    {
        return view('reports.inventory', [
            'report' => $reports->inventory(),
        ]);
    }

    public function purchases(Request $request, ReportService $reports): View
    {
        [$from, $to, $preset] = $this->period($request);

        return view('reports.purchases', [
            'report' => $reports->purchases($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'preset' => $preset,
        ]);
    }

    public function finance(Request $request, FinanceService $finance): View
    {
        [$from, $to, $preset] = $this->period($request);

        return view('reports.finance', [
            'report' => $finance->summary($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'preset' => $preset,
        ]);
    }

    public function exportSales(Request $request, ReportService $reports): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $report = $reports->sales($from, $to);

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fputcsv($output, ['Tanggal', 'Jumlah transaksi', 'Omzet']);
            fputcsv($output, ['RINGKASAN', $report['count'], $report['revenue']]);

            foreach ($report['daily'] as $row) {
                fputcsv($output, [$row['date'], $row['count'], $row['total']]);
            }

            fclose($output);
        }, "laporan-penjualan-{$report['from']}-{$report['to']}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportFinance(Request $request, FinanceService $finance): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $report = $finance->summary($from, $to);

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fputcsv($output, ['Metrik', 'Nilai']);
            fputcsv($output, ['Omzet', $report['revenue']]);
            fputcsv($output, ['HPP diketahui', $report['known_cogs']]);
            fputcsv($output, ['Laba kotor', $report['gross_profit']]);
            fputcsv($output, ['Pengeluaran operasional', $report['expenses']]);
            fputcsv($output, ['Estimasi laba operasional', $report['estimated_profit']]);
            fputcsv($output, ['Cakupan HPP (%)', $report['cogs_coverage_percent']]);
            fputcsv($output, ['Kas masuk', $report['cash_in']]);
            fputcsv($output, ['Kas keluar', $report['cash_out']]);
            fputcsv($output, ['Arus kas bersih', $report['cash_net']]);
            fputcsv($output, ['Utang pemasok', $report['supplier_payable']]);

            fclose($output);
        }, "laporan-keuangan-{$report['from']}-{$report['to']}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function period(Request $request): array
    {
        $request->validate([
            'period' => ['nullable', Rule::in(['today', 'yesterday', '7days', 'last_month', 'this_month'])],
            'from' => ['nullable', 'date', 'required_with:to'],
            'to' => ['nullable', 'date', 'required_with:from', 'after_or_equal:from'],
        ]);

        $timezone = (string) config('dapurkita.business_timezone');
        $now = Carbon::now($timezone);
        $preset = $request->string('period')->toString() ?: 'this_month';

        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->string('from')->toString(), $timezone)->startOfDay();
            $to = Carbon::parse($request->string('to')->toString(), $timezone)->endOfDay();
            $preset = 'custom';
        } else {
            [$from, $to] = match ($preset) {
                'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
                'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
                '7days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
                'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
                default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            };
        }

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to, $preset];
    }
}
