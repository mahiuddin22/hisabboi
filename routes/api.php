<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\HalakhataController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StaffActivityController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\SuperAdminController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\SystemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Full-Version RESTful API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ====================================================================
    // ১. পাবলিক রুট (Public / Guest Routes)
    // ====================================================================
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login/google', [AuthController::class, 'googleLogin'])->name('login.google');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');

    // পাবলিক সিস্টেম ও প্ল্যান তথ্য
    Route::get('/plans', [SubscriptionController::class, 'plans'])->name('plans');
    Route::get('/helpline', [SystemController::class, 'helpline'])->name('helpline');
    Route::get('/languages/{locale?}', [SystemController::class, 'translations'])->name('languages');
    Route::get('/manual', [SystemController::class, 'manual'])->name('manual');

    // ====================================================================
    // ২. অথেনটিকেটেড ইউজার রুট (সাবস্ক্রিপশন মেয়াদ শেষ হলেও অ্যাক্সেসযোগ্য)
    // ====================================================================
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/notices', [SystemController::class, 'notices'])->name('notices');

        // সাবস্ক্রিপশন ও বিলিং
        Route::prefix('subscription')->name('subscription.')->group(function () {
            Route::get('/', [SubscriptionController::class, 'index'])->name('index');
            Route::get('/status', [SubscriptionController::class, 'status'])->name('status');
            Route::post('/purchase', [SubscriptionController::class, 'store'])->name('purchase');
        });

        // ================================================================
        // ৩. সুপার অ্যাডমিন প্যানেল (SuperAdmin API)
        // ================================================================
        Route::prefix('superadmin')->name('superadmin.')->middleware('role:superadmin')->group(function () {
            Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');

            // ব্যবসা ও সাবস্ক্রিপশন ব্যবস্থাপনা
            Route::get('/businesses/{business}', [SuperAdminController::class, 'businessDetail'])->name('business.show');
            Route::post('/businesses/{business}/toggle', [SuperAdminController::class, 'toggleBusiness'])->name('business.toggle');
            Route::post('/businesses/{business}/extend', [SuperAdminController::class, 'extendSubscription'])->name('business.extend');

            // প্যাকেজ / প্ল্যান ব্যবস্থাপনা
            Route::get('/plans', [SuperAdminController::class, 'plans'])->name('plans.index');
            Route::post('/plans', [SuperAdminController::class, 'storePlan'])->name('plans.store');
            Route::put('/plans/{plan}', [SuperAdminController::class, 'updatePlan'])->name('plans.update');
            Route::delete('/plans/{plan}', [SuperAdminController::class, 'destroyPlan'])->name('plans.destroy');

            // গ্লোবাল রোল ব্যবস্থাপনা
            Route::get('/roles', [SuperAdminController::class, 'roles'])->name('roles.index');
            Route::post('/roles', [SuperAdminController::class, 'storeRole'])->name('roles.store');
            Route::put('/roles/{customRole}', [SuperAdminController::class, 'updateRole'])->name('roles.update');
            Route::delete('/roles/{customRole}', [SuperAdminController::class, 'destroyRole'])->name('roles.destroy');

            // হেল্পলাইন কনফিগারেশন
            Route::get('/helpline', [SuperAdminController::class, 'helpline'])->name('helpline.show');
            Route::post('/helpline', [SuperAdminController::class, 'updateHelpline'])->name('helpline.update');

            // সিস্টেম নোটিশ ও অটো-এক্সপায়ারি সেটিংস
            Route::get('/notices', [SuperAdminController::class, 'notices'])->name('notices.index');
            Route::post('/notices', [SuperAdminController::class, 'storeNotice'])->name('notices.store');
            Route::post('/notices/auto-expiry-settings', [SuperAdminController::class, 'updateAutoExpiryNoticeSettings'])->name('notices.auto_expiry_settings');
            Route::put('/notices/{notice}', [SuperAdminController::class, 'updateNotice'])->name('notices.update');
            Route::post('/notices/{notice}/toggle', [SuperAdminController::class, 'toggleNotice'])->name('notices.toggle');
            Route::delete('/notices/{notice}', [SuperAdminController::class, 'destroyNotice'])->name('notices.destroy');

            // ভাষা ও অনুবাদ ব্যবস্থাপনা
            Route::get('/languages', [SuperAdminController::class, 'languages'])->name('languages.index');
            Route::post('/languages/item', [SuperAdminController::class, 'updateSingleLanguageKey'])->name('languages.update_single');
            Route::post('/languages/add', [SuperAdminController::class, 'addLanguageKey'])->name('languages.add_key');
        });

        // ================================================================
        // ৪. দোকানদার ও কর্মচারীদের কার্যনির্বাহী রুট (অ্যাক্টিভ সাবস্ক্রিপশন সাপেক্ষে)
        // ================================================================
        Route::middleware('subscription')->group(function () {

            // ড্যাশবোর্ড ওভারভিউ ও চার্ট
            Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');

            // পিওএস ও বিলিং
            Route::prefix('pos')->name('pos.')->group(function () {
                Route::get('/', [PosController::class, 'index'])->name('index');
                Route::get('/search', [PosController::class, 'search'])->name('search');
                Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
            });

            // পণ্য ব্যবস্থাপনা ও বারকোড
            Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])->name('products.barcode');
            Route::apiResource('products', ProductController::class);

            // ক্যাটাগরি ও ব্র্যান্ড
            Route::apiResource('categories', CategoryController::class);
            Route::apiResource('brands', BrandController::class);

            // বিক্রয় তালিকা, বিস্তারিত, থার্মাল রিসিপ্ট ও বাতিল
            Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
            Route::apiResource('sales', SaleController::class)->only(['index', 'show', 'destroy']);

            // কাস্টমার ও বাকি খাতা
            Route::post('/customers/{customer}/pay-due', [CustomerController::class, 'payDue'])->name('customers.pay-due');
            Route::apiResource('customers', CustomerController::class);

            // দৈনন্দিন আয়-ব্যয় ও খরচের খাত
            Route::get('/expenses/categories', [ExpenseController::class, 'categories'])->name('expenses.categories');
            Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
            Route::post('/expenses/category', [ExpenseController::class, 'storeCategory'])->name('expenses.category');
            Route::apiResource('expenses', ExpenseController::class)->only(['index', 'store', 'show', 'destroy']);

            // প্রো / আনলিমিটেড প্যাকেজের সুবিধাসমূহ (হালখাতা, মহাজন ও ক্রয়, রিপোর্ট)
            Route::middleware('pro.plan')->group(function () {
                // হালখাতা ও ইভেন্ট ম্যানেজমেন্ট
                Route::prefix('halakhata')->name('halakhata.')->group(function () {
                    Route::get('/dashboard', [HalakhataController::class, 'dashboard'])->name('dashboard');

                    Route::get('/events', [HalakhataController::class, 'events'])->name('events.index');
                    Route::post('/events', [HalakhataController::class, 'storeEvent'])->name('events.store');
                    Route::get('/events/{event}', [HalakhataController::class, 'showEvent'])->name('events.show');
                    Route::put('/events/{event}', [HalakhataController::class, 'updateEvent'])->name('events.update');
                    Route::delete('/events/{event}', [HalakhataController::class, 'destroyEvent'])->name('events.destroy');
                    Route::post('/events/{event}/attach-customers', [HalakhataController::class, 'attachCustomersToEvent'])->name('events.attach');

                    Route::get('/ledger', [HalakhataController::class, 'ledger'])->name('ledger');
                    Route::post('/ledger/collect', [HalakhataController::class, 'collectPayment'])->name('ledger.collect');
                    Route::get('/ledger/receipt/{payment}', [HalakhataController::class, 'receipt'])->name('ledger.receipt');
                    Route::post('/ledger/import-csv', [HalakhataController::class, 'importCsv'])->name('ledger.import');

                    Route::get('/communication', [HalakhataController::class, 'communication'])->name('communication');
                    Route::post('/communication/send', [HalakhataController::class, 'sendCommunication'])->name('communication.send');
                    Route::post('/communication/call', [HalakhataController::class, 'logCall'])->name('communication.call');

                    Route::get('/templates', [HalakhataController::class, 'templates'])->name('templates.index');
                    Route::post('/templates', [HalakhataController::class, 'storeTemplate'])->name('templates.store');
                    Route::put('/templates/{template}', [HalakhataController::class, 'updateTemplate'])->name('templates.update');
                    Route::delete('/templates/{template}', [HalakhataController::class, 'destroyTemplate'])->name('templates.destroy');

                    Route::get('/reports', [HalakhataController::class, 'reports'])->name('reports');
                    Route::get('/reports/export', [HalakhataController::class, 'exportCsv'])->name('reports.export');
                });

                // সাপ্লায়ার ও ক্রয় চালান (মহাজনের খাতা)
                Route::apiResource('suppliers', SupplierController::class);
                Route::apiResource('purchases', PurchaseController::class)->only(['index', 'store', 'show']);

                // রিপোর্ট ও লাভ-ক্ষতি (মালিক ও ম্যানেজার)
                Route::middleware('role:owner,manager')->prefix('reports')->name('reports.')->group(function () {
                    Route::get('/', [ReportController::class, 'index'])->name('index');
                    Route::get('/export', [ReportController::class, 'export'])->name('export');
                    Route::get('/print', [ReportController::class, 'print'])->name('print');
                });
            });

            // কর্মচারী, রোল ও সেটিংস (শুধুমাত্র দোকানের মালিক)
            Route::middleware('role:owner')->group(function () {
                Route::get('/staff/activity', [StaffActivityController::class, 'index'])->name('staff.activity');

                Route::prefix('staff')->name('staff.')->group(function () {
                    Route::get('/', [StaffController::class, 'index'])->name('index');
                    Route::get('/roles', [StaffController::class, 'roles'])->name('roles');
                    Route::post('/', [StaffController::class, 'store'])->name('store');
                    Route::put('/roles/{customRole}', [StaffController::class, 'updateRolePermissions'])->name('roles.update');
                    Route::put('/{user}', [StaffController::class, 'update'])->name('update');
                    Route::put('/{user}/permissions', [StaffController::class, 'updatePermissions'])->name('permissions');
                    Route::post('/{user}/toggle', [StaffController::class, 'toggleStatus'])->name('toggle');
                    Route::delete('/{user}', [StaffController::class, 'destroy'])->name('destroy');
                });

                Route::prefix('settings')->name('settings.')->group(function () {
                    Route::get('/', [SettingController::class, 'index'])->name('index');
                    Route::post('/', [SettingController::class, 'update'])->name('update');
                    Route::put('/password', [SettingController::class, 'updatePassword'])->name('password');
                });
            });
        });
    });
});
