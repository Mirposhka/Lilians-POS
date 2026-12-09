<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Supplier;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $receiptType = (int) (Setting::first()?->receipt_type ?? 1);

        if ((int) $user->role === 2) {
            $todayStart = Carbon::now()->startOfDay();
            $todayEnd = Carbon::now()->endOfDay();

            $todaySalesCount = Sale::where('status', 'completed')
                ->where('user_id', $user->id)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->count();

            $todaySalesTotal = (int) Sale::where('status', 'completed')
                ->where('user_id', $user->id)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->sum('total_pay');

            $recentSales = Sale::with('member')
                ->where('status', 'completed')
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(5)
                ->get();

            return view('cashier.dashboard', compact(
                'todaySalesCount',
                'todaySalesTotal',
                'recentSales',
                'receiptType'
            ));
        }

        if ((int) $user->role !== 1) {
            abort(403, 'Your account does not have an assigned POS role.');
        }

        $categories = Category::count();
        $products = Product::count();
        $suppliers = Supplier::count();
        $members = Member::count();

        $salesTotal = (int) Sale::where('status', 'completed')->sum('total_pay');
        $expensesTotal = (int) Expense::sum('amount');
        $purchasesTotal = (int) Purchase::where('status', 'completed')->sum('paid_amount');

        $startDate = Carbon::now()->startOfMonth()->toDateString();
        $endDate = Carbon::now()->toDateString();

        $dailySales = Sale::where('status', 'completed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(created_at) as day, SUM(total_pay) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyPurchases = Purchase::where('status', 'completed')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(created_at) as day, SUM(paid_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyExpenses = Expense::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $chartLabels = [];
        $chartIncome = [];
        $cursor = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        while ($cursor->lte($end)) {
            $dayKey = $cursor->toDateString();
            $chartLabels[] = (int) $cursor->format('d');
            $chartIncome[] = (int) ($dailySales[$dayKey] ?? 0)
                - (int) ($dailyPurchases[$dayKey] ?? 0)
                - (int) ($dailyExpenses[$dayKey] ?? 0);
            $cursor->addDay();
        }

        $lowStockProducts = Product::with('category')
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $recentSales = Sale::with(['member', 'user'])
            ->where('status', 'completed')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'categories',
            'products',
            'suppliers',
            'members',
            'salesTotal',
            'expensesTotal',
            'purchasesTotal',
            'startDate',
            'endDate',
            'chartLabels',
            'chartIncome',
            'lowStockProducts',
            'recentSales',
            'receiptType'
        ));
    }
}
