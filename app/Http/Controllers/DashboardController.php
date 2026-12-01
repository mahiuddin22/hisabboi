<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->format('Y-m-d');
        $startOfMonth = now()->startOfMonth()->format('Y-m-d');

        // আজকের সেলস মেট্রিক্স
        $todaySales = Sale::where('date', $today)->sum('grand_total');
        $todayCashCollected = Sale::where('date', $today)->sum('paid_amount');
        $todaySalesCount = Sale::where('date', $today)->count();

        // আজকের বাকি কালেকশন (বাকি খাতা থেকে আদায়)
        $todayDueCollected = CustomerPayment::where('payment_date', $today)->sum('amount');

        // আজকের খরচ
        $todayExpense = Expense::where('date', $today)->sum('amount');

        // আজকের আনুমানিক নেট ক্যাশ ব্যালেন্স
        $todayNetCash = ($todayCashCollected + $todayDueCollected) - $todayExpense;

        // চলতি মাসের মোট সেলস ও খরচ
        $monthSales = Sale::where('date', '>=', $startOfMonth)->sum('grand_total');
        $monthExpense = Expense::where('date', '>=', $startOfMonth)->sum('amount');

        // চলতি মাসের আনুমানিক মোট মুনাফা (Gross Profit = সেলস রেভিনিউ - পণ্যের ক্রয়মূল্য)
        $monthCostOfGoods = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', auth()->user()->business_id)
            ->where('sales.date', '>=', $startOfMonth)
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $monthGrossProfit = $monthSales - $monthCostOfGoods;
        $monthNetProfit = $monthGrossProfit - $monthExpense;

        // মোট বাকি ও মহাজনের পাওনা
        $totalCustomerDue = Customer::sum('total_due');
        $totalSupplierPayable = Supplier::sum('total_payable');

        // লো স্টক প্রোডাক্ট (যেসব পণ্যের স্টক অ্যালার্ট লেভেলের নিচে নেমে গেছে)
        $lowStockProducts = Product::whereColumn('stock_quantity', '<=', 'alert_quantity')
            ->orderBy('stock_quantity', 'asc')
            ->take(6)
            ->get();
        $lowStockCount = Product::whereColumn('stock_quantity', '<=', 'alert_quantity')->count();

        // সাম্প্রতিক বিক্রির তালিকা
        $recentSales = Sale::with(['customer', 'user'])
            ->latest()
            ->take(6)
            ->get();

        // বিগত ৭ দিনের বিক্রয় ডেটা (Chart Data)
        $chartDates = [];
        $chartSales = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $chartDates[] = now()->subDays($i)->format('d M');
            $chartSales[] = (float) Sale::where('date', $d)->sum('grand_total');
        }

        // পেমেন্ট মাধ্যম ভিত্তিক হিসাব
        $paymentRatios = Sale::where('date', '>=', $startOfMonth)
            ->select('payment_type', DB::raw('SUM(grand_total) as total'))
            ->groupBy('payment_type')
            ->pluck('total', 'payment_type')
            ->toArray();

        // সাবস্ক্রিপশন ইনফো
        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        $daysLeft = $activeSub ? max(0, (int) now()->diffInDays($activeSub->ends_at, false)) : 0;

        return view('dashboard.index', compact(
            'todaySales',
            'todayCashCollected',
            'todaySalesCount',
            'todayDueCollected',
            'todayExpense',
            'todayNetCash',
            'monthSales',
            'monthExpense',
            'monthNetProfit',
            'totalCustomerDue',
            'totalSupplierPayable',
            'lowStockProducts',
            'lowStockCount',
            'recentSales',
            'activeSub',
            'daysLeft',
            'chartDates',
            'chartSales',
            'paymentRatios'
        ));
    }
}
