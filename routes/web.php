<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HalakhataController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffActivityController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('clear-cache', function () {
    Artisan::call('optimize:clear');
    return 'All cache cleared successfully';
});

// ল্যান্ডিং রিডাইরেক্ট
Route::get('/', function () {
    return redirect()->route('login');
});

// ভাষা পরিবর্তন (বাংলা / English Switcher)
Route::get('/language/{locale}', function ($locale) {
    if (in_array($locale, ['bn', 'en'])) {
        session(['locale' => $locale]);
    }
    return back();
})->name('language.switch');

// User Manual PDF File Routes (Language-Aware & Direct)
Route::get('/manual.pdf', function () {
    $locale = app()->getLocale();
    $filename = ($locale === 'bn') ? 'manual-bn.pdf' : 'manual.pdf';
    $path = public_path($filename);
    if (!file_exists($path)) {
        $path = public_path('manual.pdf');
    }
    if (!file_exists($path)) {
        abort(404, 'User manual PDF not found.');
    }
    $downloadName = ($locale === 'bn') ? 'HisabBoi_User_Manual_BN.pdf' : 'HisabBoi_User_Manual_EN.pdf';
    return response()->file($path, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $downloadName . '"',
    ]);
})->name('manual.pdf');

Route::get('/manual-bn.pdf', function () {
    $path = public_path('manual-bn.pdf');
    if (!file_exists($path)) {
        abort(404, 'Bangla user manual PDF not found.');
    }
    return response()->file($path, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="HisabBoi_User_Manual_BN.pdf"',
    ]);
})->name('manual.bn');

Route::get('/manual-en.pdf', function () {
    $path = public_path('manual.pdf');
    if (!file_exists($path)) {
        abort(404, 'English user manual PDF not found.');
    }
    return response()->file($path, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="HisabBoi_User_Manual_EN.pdf"',
    ]);
})->name('manual.en');

// অথেনটিকেশন (গেস্ট ইউজার)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // পাসওয়ার্ড পুনরুদ্ধার (ইমেইল ভেরিফিকেশন লিংক)
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// অথেনটিকেটেড ইউজার
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ইউজার ম্যানুয়াল (Full-page Flipbook)
    Route::get('/manual', [ManualController::class, 'index'])->name('manual');

    // সাবস্ক্রিপশন ও বিলিং পেজ (মেয়াদ শেষ হলেও যেন ইউজার রিনিউ করতে পারে)
    Route::prefix('subscription')->name('subscription.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('/notice', [SubscriptionController::class, 'notice'])->name('notice');
        Route::post('/purchase', [SubscriptionController::class, 'store'])->name('purchase');
    });

    // সুপার অ্যাডমিন প্যানেল
    Route::prefix('superadmin')->name('superadmin.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/business/{business}/toggle', [SuperAdminController::class, 'toggleBusiness'])->name('business.toggle');
        Route::get('/plans', [SuperAdminController::class, 'plans'])->name('plans');
        Route::post('/plans', [SuperAdminController::class, 'storePlan'])->name('plans.store');
        Route::post('/plans/{plan}', [SuperAdminController::class, 'updatePlan'])->name('plans.update');
        Route::delete('/plans/{plan}', [SuperAdminController::class, 'destroyPlan'])->name('plans.destroy');

        // রোল ব্যবস্থাপনা
        Route::get('/roles', [SuperAdminController::class, 'roles'])->name('roles.index');
        Route::post('/roles', [SuperAdminController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{customRole}', [SuperAdminController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{customRole}', [SuperAdminController::class, 'destroyRole'])->name('roles.destroy');

        // ব্যবসা বিস্তারিত
        Route::get('/businesses/{business}', [SuperAdminController::class, 'businessDetail'])->name('business.show');
        Route::post('/businesses/{business}/extend', [SuperAdminController::class, 'extendSubscription'])->name('business.extend');

        // হেল্পলাইন কনফিগারেশন
        Route::get('/helpline', [SuperAdminController::class, 'helpline'])->name('helpline');
        Route::post('/helpline', [SuperAdminController::class, 'updateHelpline'])->name('helpline.update');

        // সিস্টেম নোটিশ ব্যবস্থাপনা (ইমার্জেন্সি ও সাধারণ নোটিশ)
        Route::get('/notices', [SuperAdminController::class, 'notices'])->name('notices.index');
        Route::post('/notices', [SuperAdminController::class, 'storeNotice'])->name('notices.store');
        Route::post('/notices/auto-expiry-settings', [SuperAdminController::class, 'updateAutoExpiryNoticeSettings'])->name('notices.auto_expiry_settings');
        Route::put('/notices/{notice}', [SuperAdminController::class, 'updateNotice'])->name('notices.update');
        Route::post('/notices/{notice}/toggle', [SuperAdminController::class, 'toggleNotice'])->name('notices.toggle');
        Route::delete('/notices/{notice}', [SuperAdminController::class, 'destroyNotice'])->name('notices.destroy');

        // ভাষা ও অনুবাদ ব্যবস্থাপনা (Language Management)
        Route::get('/languages', [SuperAdminController::class, 'languages'])->name('languages');
        Route::post('/languages/item', [SuperAdminController::class, 'updateSingleLanguageKey'])->name('languages.update_single');
        Route::post('/languages/add', [SuperAdminController::class, 'addLanguageKey'])->name('languages.add_key');

        // মোবাইল অ্যাপ সেটিংস ও এপিকে আপলোড (শুধুমাত্র ওয়েব প্যানেল)
        Route::get('/app-settings', [SuperAdminController::class, 'appSettings'])->name('app_settings');
        Route::post('/app-settings', [SuperAdminController::class, 'updateAppSettings'])->name('app_settings.update');
        Route::delete('/app-settings/apk', [SuperAdminController::class, 'deleteAppApk'])->name('app_settings.delete_apk');
    });

    // মোবাইল অ্যাপ (APK) সরাসরি ডাউনলোড (লগইনকৃত ইউজারদের জন্য)
    Route::get('/mobile-app/download', [DashboardController::class, 'downloadMobileApp'])->name('mobile-app.download');

    // দোকানদার ও কর্মচারীদের কার্যনির্বাহী রুট (সাবস্ক্রিপশন অ্যাক্টিভ থাকা সাপেক্ষে)
    Route::middleware('subscription')->group(function () {
        // ড্যাশবোর্ড
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // পিওএস ও বিলিং
        Route::prefix('pos')->name('pos.')->group(function () {
            Route::get('/', [PosController::class, 'index'])->name('index');
            Route::get('/search', [PosController::class, 'search'])->name('search');
            Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        });

        // পণ্য ব্যবস্থাপনা
        Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])->name('products.barcode');
        Route::resource('products', ProductController::class);

        // ক্যাটাগরি ও ব্র্যান্ড
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('brands', BrandController::class)->except(['create', 'show', 'edit']);

        // বিক্রয় তালিকা ও থার্মাল রিসিপ্ট
        Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
        Route::resource('sales', SaleController::class)->only(['index', 'show', 'destroy']);

        // কাস্টমার ও বাকি খাতা
        Route::post('/customers/{customer}/pay-due', [CustomerController::class, 'payDue'])->name('customers.pay-due');
        Route::resource('customers', CustomerController::class);

        // দৈনন্দিন আয়-ব্যয়
        Route::post('/expenses/category', [ExpenseController::class, 'storeCategory'])->name('expenses.category');
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'destroy']);

        // প্রো / আনলিমিটেড প্যাকেজের সুবিধাসমূহ (হালখাতা, মহাজন ও ক্রয়, রিপোর্ট)
        Route::middleware('pro.plan')->group(function () {
            // হালখাতা ও ইভেন্ট ম্যানেজমেন্ট
            Route::prefix('halakhata')->name('halakhata.')->group(function () {
                Route::get('/dashboard', [HalakhataController::class, 'dashboard'])->name('dashboard');

                Route::get('/events', [HalakhataController::class, 'events'])->name('events');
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

                Route::get('/templates', [HalakhataController::class, 'templates'])->name('templates');
                Route::post('/templates', [HalakhataController::class, 'storeTemplate'])->name('templates.store');
                Route::put('/templates/{template}', [HalakhataController::class, 'updateTemplate'])->name('templates.update');
                Route::delete('/templates/{template}', [HalakhataController::class, 'destroyTemplate'])->name('templates.destroy');

                Route::get('/reports', [HalakhataController::class, 'reports'])->name('reports');
                Route::get('/reports/export', [HalakhataController::class, 'exportCsv'])->name('reports.export');
            });

            // সাপ্লায়ার ও ক্রয় চালান (মহাজনের খাতা)
            Route::resource('suppliers', SupplierController::class)->except(['create', 'show', 'edit']);
            Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store']);

            // রিপোর্ট ও লাভ-ক্ষতি (মালিক ও ম্যানেজারদের জন্য)
            Route::middleware('role:owner,manager')->group(function () {
                Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
                Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
                Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
            });
        });

        // কর্মচারী ও সেটিংস (শুধুমাত্র দোকানের মালিকদের জন্য)
        Route::middleware('role:owner')->group(function () {
            Route::get('/staff/activity', [StaffActivityController::class, 'index'])->name('staff.activity');

            Route::prefix('staff')->name('staff.')->group(function () {
                Route::get('/', [StaffController::class, 'index'])->name('index');
                Route::get('/roles', [StaffController::class, 'roles'])->name('roles');
                Route::post('/', [StaffController::class, 'store'])->name('store');
                Route::put('/{user}', [StaffController::class, 'update'])->name('update');
                Route::put('/{user}/permissions', [StaffController::class, 'updatePermissions'])->name('permissions');
                Route::post('/{user}/toggle', [StaffController::class, 'toggleStatus'])->name('toggle');
                Route::delete('/{user}', [StaffController::class, 'destroy'])->name('destroy');
                Route::put('/roles/{customRole}', [StaffController::class, 'updateRolePermissions'])->name('roles.update');
            });

            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::put('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password');
        });
    });
});
