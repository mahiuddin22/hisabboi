<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.view')) {
            abort(403, 'রিপোর্ট দেখার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $data = $this->reportService->getReportData(auth()->user(), $startDate, $endDate, 15, true);
        $summary = $data['summary'];

        return view('reports.index', [
            'startDate' => $data['start_date'],
            'endDate' => $data['end_date'],
            'totalSales' => $summary['total_sales'],
            'totalDiscount' => $summary['total_discount'],
            'totalDue' => $summary['total_due'],
            'salesCount' => $summary['sales_count'],
            'costOfGoods' => $summary['cost_of_goods'],
            'grossProfit' => $summary['gross_profit'],
            'totalExpenses' => $summary['total_expenses'],
            'netProfit' => $summary['net_profit'],
            'topProducts' => $data['top_products'],
            'productSales' => $data['product_sales'],
            'sales' => $data['sales'],
            'expenses' => $data['expenses'],
            'paymentBreakdown' => $data['payment_breakdown'],
        ]);
    }

    public function export(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.export')) {
            abort(403, 'রিপোর্ট এক্সেল বা সিএসভি ডাউনলোড করার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'sales');

        return $this->reportService->streamCsvExport(auth()->user(), $startDate, $endDate, $type);
    }

    public function print(Request $request)
    {
        if (!auth()->user()->hasPermission('reports.view')) {
            abort(403, 'রিপোর্ট প্রিন্ট করার অনুমতি আপনার নেই।');
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'all');

        $data = $this->reportService->getPrintData(auth()->user(), $startDate, $endDate, $type);

        return view('reports.print', $data);
    }
}
