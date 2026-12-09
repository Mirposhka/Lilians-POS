<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PDF;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = Carbon::now()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->toDateString();

        if ($request->filled(['start_date', 'end_date'])) {
            $validated = $request->validate([
                'start_date' => ['date'],
                'end_date' => ['date', 'after_or_equal:start_date'],
            ]);
            $startDate = $validated['start_date'];
            $endDate = $validated['end_date'];
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $summarySales = (int) Sale::where('status', 'completed')->whereBetween('created_at', [$start, $end])->sum('total_pay');
        $summaryPurchases = (int) Purchase::where('status', 'completed')->whereBetween('created_at', [$start, $end])->sum('paid_amount');
        $summaryExpenses = (int) Expense::whereBetween('created_at', [$start, $end])->sum('amount');
        $summaryIncome = $summarySales - $summaryPurchases - $summaryExpenses;

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'summarySales',
            'summaryPurchases',
            'summaryExpenses',
            'summaryIncome'
        ));
    }

    public function getData(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $dailySales = Sale::where('status', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, SUM(total_pay) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyPurchases = Purchase::where('status', 'completed')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, SUM(paid_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyExpenses = Expense::whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $rows = [];
        $index = 1;
        $totalIncome = 0;
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dayKey = $cursor->toDateString();
            $saleSum = (int) ($dailySales[$dayKey] ?? 0);
            $purchaseSum = (int) ($dailyPurchases[$dayKey] ?? 0);
            $expenseSum = (int) ($dailyExpenses[$dayKey] ?? 0);
            $income = $saleSum - $purchaseSum - $expenseSum;
            $totalIncome += $income;

            $rows[] = [
                'DT_RowIndex' => $index++,
                'date' => format_date($dayKey, false),
                'sales' => '₱ ' . format_currency($saleSum),
                'purchases' => '₱ ' . format_currency($purchaseSum),
                'expenses' => '₱ ' . format_currency($expenseSum),
                'income' => ($income < 0 ? '-₱ ' : '₱ ') . format_currency(abs($income)),
            ];

            $cursor->addDay();
        }

        $rows[] = [
            'DT_RowIndex' => '',
            'date' => '',
            'sales' => '',
            'purchases' => '',
            'expenses' => 'Total Income',
            'income' => ($totalIncome < 0 ? '-₱ ' : '₱ ') . format_currency(abs($totalIncome)),
        ];

        return $rows;
    }

    public function data(string $startDate, string $endDate)
    {
        return datatables()
            ->of($this->getData($startDate, $endDate))
            ->make(true);
    }

    public function exportPdf(string $startDate, string $endDate)
    {
        $rows = $this->getData($startDate, $endDate);
        $pdf = PDF::loadView('reports.pdf', compact('startDate', 'endDate', 'rows'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Income-Report-' . date('Y-m-d-His') . '.pdf');
    }
}
