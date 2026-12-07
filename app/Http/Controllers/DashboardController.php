<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index()
    {
        $summary = $this->dashboardService->getSummary(auth()->user());
        $mobileApp = SystemSetting::getMobileApp();
        $hasApk = !empty($mobileApp['apk_path']) && Storage::disk('local')->exists($mobileApp['apk_path']);

        return view('dashboard.index', [
            'todaySales' => $summary['today_sales'],
            'todayCashCollected' => $summary['today_cash_collected'],
            'todaySalesCount' => $summary['today_sales_count'],
            'todayDueCollected' => $summary['today_due_collected'],
            'todayExpense' => $summary['today_expense'],
            'todayNetCash' => $summary['today_net_cash'],
            'monthSales' => $summary['month_sales'],
            'monthExpense' => $summary['month_expense'],
            'monthNetProfit' => $summary['month_net_profit'],
            'totalCustomerDue' => $summary['total_customer_due'],
            'totalSupplierPayable' => $summary['total_supplier_payable'],
            'lowStockProducts' => $summary['low_stock_products'],
            'lowStockCount' => $summary['low_stock_count'],
            'expiringProducts' => $summary['expiring_soon_products'],
            'expiringSoonCount' => $summary['expiring_soon_count'],
            'expiredCount' => $summary['expired_count'],
            'expiringAlertCount' => $summary['expiring_alert_count'],
            'recentSales' => $summary['recent_sales'],
            'activeSub' => $summary['active_subscription'],
            'daysLeft' => $summary['days_left'],
            'chartDates' => $summary['chart_dates'],
            'chartSales' => $summary['chart_sales'],
            'paymentRatios' => $summary['payment_ratios'],
            'mobileApp' => $mobileApp,
            'hasApk' => $hasApk,
        ]);
    }

    public function downloadMobileApp()
    {
        $mobileApp = SystemSetting::getMobileApp();
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        if ((!$mobileApp['is_active'] && !$isSuperAdmin) || empty($mobileApp['apk_path']) || !Storage::disk('local')->exists($mobileApp['apk_path'])) {
            return back()->with('error', 'দুঃখিত, এই মুহূর্তে মোবাইল অ্যাপ (APK) ডাউনলোডের জন্য পাওয়া যাচ্ছে না।');
        }

        $versionSlug = Str::slug($mobileApp['version'] ?: 'latest', '-');
        $downloadName = 'HisabBoi-v' . $versionSlug . '.apk';

        return Storage::disk('local')->download(
            $mobileApp['apk_path'],
            $downloadName,
            ['Content-Type' => 'application/vnd.android.package-archive']
        );
    }
}
