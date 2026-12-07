<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public function getSummaryMetrics(int $businessId, string $startDate, string $endDate): array
    {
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

        return [
            'total_sales' => $totalSales,
            'total_discount' => $totalDiscount,
            'total_due' => $totalDue,
            'sales_count' => $salesCount,
            'cost_of_goods' => $costOfGoods,
            'gross_profit' => $grossProfit,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
        ];
    }

    public function getProductSales(int $businessId, string $startDate, string $endDate, ?int $limit = null): Collection
    {
        $query = DB::table('sale_items')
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
            ->orderBy('total_qty', 'desc');

        if ($limit !== null) {
            $query->take($limit);
        }

        return $query->get();
    }

    public function getReportData(
        User $user,
        string $startDate,
        string $endDate,
        int $perPage = 15,
        bool $withQueryString = false
    ): array {
        $businessId = $user->business_id;
        $summary = $this->getSummaryMetrics($businessId, $startDate, $endDate);
        $productSales = $this->getProductSales($businessId, $startDate, $endDate);

        $sales = Sale::whereBetween('date', [$startDate, $endDate])
            ->with(['customer', 'user', 'items.product'])
            ->latest('date')
            ->latest('id')
            ->paginate($perPage, ['*'], 'sales_page');

        $expenses = Expense::whereBetween('date', [$startDate, $endDate])
            ->with('category')
            ->latest('date')
            ->paginate($perPage, ['*'], 'expenses_page');

        if ($withQueryString) {
            $sales->withQueryString();
            $expenses->withQueryString();
        }

        $paymentBreakdown = Sale::whereBetween('date', [$startDate, $endDate])
            ->select('payment_type', DB::raw('SUM(paid_amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_type')
            ->get();

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'summary' => $summary,
            'top_products' => $productSales->take(5)->values(),
            'product_sales' => $productSales,
            'payment_breakdown' => $paymentBreakdown,
            'sales' => $sales,
            'expenses' => $expenses,
        ];
    }

    public function getPrintData(User $user, string $startDate, string $endDate, string $type = 'all'): array
    {
        $business = $user->business;
        $summary = $this->getSummaryMetrics($business->id, $startDate, $endDate);

        $sales = Sale::whereBetween('date', [$startDate, $endDate])
            ->with(['customer', 'user'])
            ->latest('date')
            ->latest('id')
            ->take(100)
            ->get();

        $productSales = $this->getProductSales($business->id, $startDate, $endDate, 50);

        return [
            'business' => $business,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'type' => $type,
            'totalSales' => $summary['total_sales'],
            'totalDiscount' => $summary['total_discount'],
            'totalDue' => $summary['total_due'],
            'salesCount' => $summary['sales_count'],
            'costOfGoods' => $summary['cost_of_goods'],
            'grossProfit' => $summary['gross_profit'],
            'totalExpenses' => $summary['total_expenses'],
            'netProfit' => $summary['net_profit'],
            'sales' => $sales,
            'productSales' => $productSales,
        ];
    }

    public function streamCsvExport(User $user, string $startDate, string $endDate, string $type = 'sales'): StreamedResponse
    {
        $business = $user->business;
        $filename = "{$type}-report-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($type, $startDate, $endDate, $business) {
            $handle = fopen('php://output', 'w');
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
                $products = $this->getProductSales($business->id, $startDate, $endDate);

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
            } else {
                fputcsv($handle, ['খাত', 'পরিমাণ (৳)']);
                $summary = $this->getSummaryMetrics($business->id, $startDate, $endDate);

                fputcsv($handle, ['মোট বিক্রয় আয় (Total Sales)', $summary['total_sales']]);
                fputcsv($handle, ['বিক্রিত পণ্যের ক্রয়মূল্য (COGS)', $summary['cost_of_goods']]);
                fputcsv($handle, ['মোট লাভ (Gross Profit)', $summary['gross_profit']]);
                fputcsv($handle, ['দোকানের মোট খরচ (Expenses)', $summary['total_expenses']]);
                fputcsv($handle, ['আসল নিট লাভ/ক্ষতি (Net Profit)', $summary['net_profit']]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
