<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(Request $request)
    {
        $today = now()->format('Y-m-d');
        $startOfMonth = now()->startOfMonth()->format('Y-m-d');

        $todaySales = (float) Sale::where('date', $today)->sum('grand_total');
        $todayCashCollected = (float) Sale::where('date', $today)->sum('paid_amount');
        $todaySalesCount = Sale::where('date', $today)->count();
        $todayDueCollected = (float) CustomerPayment::where('payment_date', $today)->sum('amount');
        $todayExpense = (float) Expense::where('date', $today)->sum('amount');
        $todayNetCash = ($todayCashCollected + $todayDueCollected) - $todayExpense;

        $monthSales = (float) Sale::where('date', '>=', $startOfMonth)->sum('grand_total');
        $monthExpense = (float) Expense::where('date', '>=', $startOfMonth)->sum('amount');

        $monthCostOfGoods = (float) DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $request->user()->business_id)
            ->where('sales.date', '>=', $startOfMonth)
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $monthGrossProfit = $monthSales - $monthCostOfGoods;
        $monthNetProfit = $monthGrossProfit - $monthExpense;

        $totalCustomerDue = (float) Customer::sum('total_due');
        $totalSupplierPayable = (float) Supplier::sum('total_payable');

        $lowStockProducts = Product::whereColumn('stock_quantity', '<=', 'alert_quantity')
            ->orderBy('stock_quantity', 'asc')
            ->take(6)
            ->get();
        $lowStockCount = Product::whereColumn('stock_quantity', '<=', 'alert_quantity')->count();

        $recentSales = Sale::with(['customer', 'user'])
            ->latest()
            ->take(6)
            ->get();

        $chartDates = [];
        $chartSales = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $chartDates[] = now()->subDays($i)->format('d M');
            $chartSales[] = (float) Sale::where('date', $d)->sum('grand_total');
        }

        $paymentRatios = Sale::where('date', '>=', $startOfMonth)
            ->select('payment_type', DB::raw('SUM(grand_total) as total'))
            ->groupBy('payment_type')
            ->pluck('total', 'payment_type')
            ->toArray();

        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription()->with('plan')->first() : null;
        $daysLeft = $activeSub ? max(0, (int) now()->diffInDays($activeSub->ends_at, false)) : 0;
        $hasProPlan = $request->user()->isSuperAdmin() || ($business ? $business->hasProPlan() : false);

        return response()->json([
            'success' => true,
            'data' => [
                'today_sales' => $todaySales,
                'today_cash_collected' => $todayCashCollected,
                'today_sales_count' => $todaySalesCount,
                'today_due_collected' => $todayDueCollected,
                'today_expense' => $todayExpense,
                'today_net_cash' => $todayNetCash,
                'month_sales' => $monthSales,
                'month_expense' => $monthExpense,
                'month_gross_profit' => $monthGrossProfit,
                'month_net_profit' => $monthNetProfit,
                'total_customer_due' => $totalCustomerDue,
                'total_supplier_payable' => $totalSupplierPayable,
                'low_stock_count' => $lowStockCount,
                'low_stock_products' => $lowStockProducts,
                'recent_sales' => $recentSales,
                'chart_dates' => $chartDates,
                'chart_sales' => $chartSales,
                'payment_ratios' => $paymentRatios,
                'active_subscription' => $activeSub,
                'has_pro_plan' => $hasProPlan,
                'days_left' => $daysLeft,
            ],
        ]);
    }
}
