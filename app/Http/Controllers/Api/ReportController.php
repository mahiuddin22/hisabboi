<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('reports.view')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট দেখার অনুমতি আপনার নেই।'], 403);
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getReportData(
                $request->user(),
                $startDate,
                $endDate,
                (int) $request->get('per_page', 15)
            ),
        ]);
    }

    public function export(Request $request)
    {
        if (!$request->user()->hasPermission('reports.export')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট এক্সেল বা সিএসভি ডাউনলোড করার অনুমতি আপনার নেই।'], 403);
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'sales');

        return $this->reportService->streamCsvExport($request->user(), $startDate, $endDate, $type);
    }

    public function print(Request $request)
    {
        if (!$request->user()->hasPermission('reports.view')) {
            return response()->json(['success' => false, 'message' => 'রিপোর্ট প্রিন্ট করার অনুমতি আপনার নেই।'], 403);
        }

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $type = $request->get('type', 'all');

        return response()->json([
            'success' => true,
            'data' => $this->reportService->getPrintData($request->user(), $startDate, $endDate, $type),
        ]);
    }
}
