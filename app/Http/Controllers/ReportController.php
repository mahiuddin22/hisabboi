<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.view')) {
            abort(403, 'রিপোর্ট দেখার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $businessId = auth()->user()->business_id;

        // মোট বিক্রয়
        $totalSales = Sale::whereBetween('date', [$startDate, $endDate])->sum('grand_total');
        $totalDiscount = Sale::whereBetween('date', [$startDate, $endDate])->sum('discount');
        $totalDue = Sale::whereBetween('date', [$startDate, $endDate])->sum('due_amount');
        $salesCount = Sale::whereBetween('date', [$startDate, $endDate])->count();

        // বিক্রিত পণ্যের মোট কেনা দাম (Cost of Goods Sold - COGS)
        $costOfGoods = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $businessId)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        // মোট মোট লাভ (Gross Profit)
        $grossProfit = $totalSales - $costOfGoods;

        // মোট অন্যান্য খরচ (Operating Expenses)
        $totalExpenses = Expense::whereBetween('date', [$startDate, $endDate])->sum('amount');

        // আসল নিট লাভ বা ক্ষতি (Net Profit / Loss)
        $netProfit = $grossProfit - $totalExpenses;

        // সর্বাধিক বিক্রিত শীর্ষ পণ্য ও লাভ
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

        // শীর্ষ ৫টি পণ্য (ড্যাশবোর্ড কার্ডের জন্য)
        $topProducts = $productSales->take(5);

        // বিক্রয় চালান তালিকা (Sales Invoices List)
        $sales = Sale::whereBetween('date', [$startDate, $endDate])
            ->with(['customer', 'user', 'items.product'])
            ->latest('date')
            ->latest('id')
            ->paginate(15, ['*'], 'sales_page')
            ->withQueryString();

        // খরচের বিস্তারিত তালিকা
        $expenses = Expense::whereBetween('date', [$startDate, $endDate])
            ->with('category')
            ->latest('date')
            ->paginate(15, ['*'], 'expenses_page')
            ->withQueryString();

        // পেমেন্ট মেথড ব্রেকডাউন
        $paymentBreakdown = Sale::whereBetween('date', [$startDate, $endDate])
            ->select('payment_type', DB::raw('SUM(paid_amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_type')
            ->get();

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'totalSales',
            'totalDiscount',
            'totalDue',
            'salesCount',
            'costOfGoods',
            'grossProfit',
            'totalExpenses',
            'netProfit',
            'topProducts',
            'productSales',
            'sales',
            'expenses',
            'paymentBreakdown'
        ));
    }

    /**
     * এক্সেল / সিএসভি ফাইল ডাউনলোড (Excel / CSV Export)
     */
    public function export(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.export')) {
            abort(403, 'রিপোর্ট এক্সেল বা সিএসভি ডাউনলোড করার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'sales'); // sales, products, expenses, summary
        $business = auth()->user()->business;

        $filename = "{$type}-report-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($type, $startDate, $endDate, $business) {
            $handle = fopen('php://output', 'w');
            // মাইক্রোসফট এক্সেলে বাংলা ফন্ট সঠিকভাবে দেখাতে UTF-8 BOM
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($type === 'sales') {
                fputcsv($handle, ['ইনভয়েস নং', 'তারিখ', 'গ্রাহকের নাম', 'মোবাইল নম্বর', 'মোট মূল্য (৳)', 'ছাড় (৳)', 'সর্বমোট বিল (৳)', 'পরিশোধিত (৳)', 'বকেয়া (৳)', 'পেমেন্ট মাধ্যম', 'বিল প্রস্তুতকারক']);
                $sales = Sale::whereBetween('date', [$startDate, $endDate])
                    ->with(['customer', 'user'])
                    ->latest('date')
                    ->latest('id')
                    ->get();

                foreach ($sales as $s) {
                    fputcsv($handle, [
                        $s->invoice_no,
                        $s->date->format('d/m/Y'),
                        $s->customer->name ?? 'সাধারণ ক্রেতা',
                        $s->customer->phone ?? 'N/A',
                        $s->subtotal,
                        $s->discount,
                        $s->grand_total,
                        $s->paid_amount,
                        $s->due_amount,
                        strtoupper($s->payment_type),
                        $s->user->name ?? '',
                    ]);
                }
            } elseif ($type === 'products') {
                fputcsv($handle, ['পণ্যের নাম', 'বারকোড/কোড', 'ক্যাটাগরি', 'বিক্রিত পরিমাণ', 'একক', 'মোট বিক্রয়মূল্য (৳)', 'মোট ক্রয়মূল্য (৳)', 'মোট লাভ (৳)']);
                $products = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                    ->where('sales.business_id', $business->id)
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

                foreach ($products as $p) {
                    fputcsv($handle, [
                        $p->name,
                        $p->code ?? '',
                        $p->category_name ?? 'N/A',
                        $p->total_qty,
                        $p->unit,
                        $p->total_revenue,
                        $p->total_cost,
                        $p->total_profit,
                    ]);
                }
            } elseif ($type === 'expenses') {
                fputcsv($handle, ['তারিখ', 'ক্যাটাগরি', 'খরচের বিবরণ / নোট', 'খরচের পরিমাণ (৳)']);
                $expenses = Expense::whereBetween('date', [$startDate, $endDate])
                    ->with('category')
                    ->latest('date')
                    ->get();

                foreach ($expenses as $e) {
                    fputcsv($handle, [
                        $e->date->format('d/m/Y'),
                        $e->category->name ?? 'সাধারণ খরচ',
                        $e->note ?? '',
                        $e->amount,
                    ]);
                }
            } else { // summary
                fputcsv($handle, ['খাত', 'পরিমাণ (৳)']);
                $totalSales = Sale::whereBetween('date', [$startDate, $endDate])->sum('grand_total');
                $costOfGoods = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->where('sales.business_id', $business->id)
                    ->whereBetween('sales.date', [$startDate, $endDate])
                    ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));
                $totalExpenses = Expense::whereBetween('date', [$startDate, $endDate])->sum('amount');
                $grossProfit = $totalSales - $costOfGoods;
                $netProfit = $grossProfit - $totalExpenses;

                fputcsv($handle, ['মোট বিক্রয় আয় (Total Sales)', $totalSales]);
                fputcsv($handle, ['বিক্রিত পণ্যের ক্রয়মূল্য (COGS)', $costOfGoods]);
                fputcsv($handle, ['মোট লাভ (Gross Profit)', $grossProfit]);
                fputcsv($handle, ['দোকানের মোট খরচ (Expenses)', $totalExpenses]);
                fputcsv($handle, ['আসল নিট লাভ/ক্ষতি (Net Profit)', $netProfit]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * প্রিন্ট ও পিডিএফ রিপোর্ট ভিউ (Printable / PDF Report View)
     */
    public function print(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.view')) {
            abort(403, 'রিপোর্ট প্রিন্ট করার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'all'); // all, sales, products
        $business = auth()->user()->business;

        $totalSales = Sale::whereBetween('date', [$startDate, $endDate])->sum('grand_total');
        $totalDiscount = Sale::whereBetween('date', [$startDate, $endDate])->sum('discount');
        $totalDue = Sale::whereBetween('date', [$startDate, $endDate])->sum('due_amount');
        $salesCount = Sale::whereBetween('date', [$startDate, $endDate])->count();

        $costOfGoods = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.business_id', $business->id)
            ->whereBetween('sales.date', [$startDate, $endDate])
            ->sum(DB::raw('sale_items.quantity * sale_items.unit_cost'));

        $grossProfit = $totalSales - $costOfGoods;
        $totalExpenses = Expense::whereBetween('date', [$startDate, $endDate])->sum('amount');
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

        return view('reports.print', compact(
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
        ));
    }
}
