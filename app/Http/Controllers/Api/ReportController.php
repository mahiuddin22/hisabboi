<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ReportController as WebReportController;
use App\Models\Expense;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends WebReportController
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('reports.view')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট দেখার অনুমতি আপনার নেই।'], 403);
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $businessId = $request->user()->business_id;

        $totalSales = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('grand_total');
        $totalDiscount = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('discount');
        $totalDue = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('due_amount');
        $salesCount = Sale::whereBetween('date', [$startDate, $endDate])->count();

        $costOfGoods = (float) DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $businessId)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $grossProfit = $totalSales - $costOfGoods;
        $totalExpenses = (float) Expense::whereBetween('date', [$startDate, $endDate])->sum('amount');
        $netProfit = $grossProfit - $totalExpenses;

        $productSales = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales.business_id', $businessId)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->select(
                'products.name',
                'products.code',
                'products.unit',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as total_qty'),
                DB::raw('SUM(sale_items.subtotal) as total_revenue'),
                DB::raw('SUM(sale_items.quantity * sale_items.unit_cost) as total_cost'),
                DB::raw('SUM(sale_items.subtotal - (sale_items.quantity * sale_items.unit_cost)) as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.code', 'products.unit', 'categories.name')
            ->orderBy('total_qty', 'desc')
            ->get();

        $sales = Sale::whereBetween('date', [$startDate, $endDate])
            ->with(['customer', 'user', 'items.product'])
            ->latest('date')
            ->latest('id')
            ->paginate($request->get('per_page', 15), ['*'], 'sales_page');

        $expenses = Expense::whereBetween('date', [$startDate, $endDate])
            ->with('category')
            ->latest('date')
            ->paginate($request->get('per_page', 15), ['*'], 'expenses_page');

        $paymentBreakdown = Sale::whereBetween('date', [$startDate, $endDate])
            ->select('payment_type', DB::raw('SUM(paid_amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_type')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'summary' => [
                    'total_sales' => $totalSales,
                    'total_discount' => $totalDiscount,
                    'total_due' => $totalDue,
                    'sales_count' => $salesCount,
                    'cost_of_goods' => $costOfGoods,
                    'gross_profit' => $grossProfit,
                    'total_expenses' => $totalExpenses,
                    'net_profit' => $netProfit,
                ],
                'top_products' => $productSales->take(5)->values(),
                'product_sales' => $productSales,
                'payment_breakdown' => $paymentBreakdown,
                'sales' => $sales,
                'expenses' => $expenses,
            ],
        ]);
    }

    public function export(Request $request)
    {
        if (!$request->user()->hasPermission('reports.export')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট এক্সেল বা সিএসভি ডাউনলোড করার অনুমতি আপনার নেই।'], 403);
        }

        return parent::export($request);
    }

    public function print(Request $request)
    {
        if (!$request->user()->hasPermission('reports.view')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট প্রিন্ট করার অনুমতি আপনার নেই।'], 403);
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'all');
        $business = $request->user()->business;

        $totalSales = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('grand_total');
        $totalDiscount = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('discount');
        $totalDue = (float) Sale::whereBetween('date', [$startDate, $endDate])->sum('due_amount');
        $salesCount = Sale::whereBetween('date', [$startDate, $endDate])->count();

        $costOfGoods = (float) DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $business->id)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $grossProfit = $totalSales - $costOfGoods;
        $totalExpenses = (float) Expense::whereBetween('date', [$startDate, $endDate])->sum('amount');
        $netProfit = $grossProfit - $totalExpenses;

        $sales = Sale::whereBetween('date', [$startDate, $endDate])
            ->with(['customer', 'user'])
            ->latest('date')
            ->latest('id')
            ->take(100)
            ->get();

        $productSales = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales.business_id', $business->id)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->select(
                'products.name',
                'products.unit',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as total_qty'),
                DB::raw('SUM(sale_items.subtotal) as total_revenue'),
                DB::raw('SUM(sale_items.subtotal - (sale_items.quantity * sale_items.unit_cost)) as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.unit', 'categories.name')
            ->orderBy('total_qty', 'desc')
            ->take(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => compact(
                'business',
                'startDate',
                'endDate',
                'type',
                'totalSales',
                'totalDiscount',
                'totalDue',
                'salesCount',
                'costOfGoods',
                'grossProfit',
                'totalExpenses',
                'netProfit',
                'sales',
                'productSales'
            ),
        ]);
    }
}
