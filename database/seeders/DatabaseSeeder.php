<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\HalakhataCommLog;
use App\Models\HalakhataEvent;
use App\Models\HalakhataEventCustomer;
use App\Models\HalakhataTemplate;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Subscription;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ১. সাবস্ক্রিপশন প্ল্যানসমূহ তৈরি
        $trialPlan = Plan::create([
            'name' => 'ফ্রি ট্রায়াল',
            'slug' => 'trial',
            'description' => '১৪ দিনের বিনামূল্যে পরখ করে দেখার ট্রায়াল প্যাকেজ',
            'monthly_price' => 0,
            'yearly_price' => 0,
            'product_limit' => 50,
            'user_limit' => 1,
            'invoice_limit_monthly' => 200,
            'trial_days' => 14,
            'features' => ['পণ্য ব্যবস্থাপনা', 'পিওএস ও প্রিন্ট', 'দৈনন্দিন আয়-ব্যয়'],
            'is_active' => true,
        ]);

        $basicPlan = Plan::create([
            'name' => 'বেসিক প্যাকেজ',
            'slug' => 'basic',
            'description' => 'ছোট ও সাধারণ মুদি/রিটেইল দোকানের জন্য আদর্শ',
            'monthly_price' => 500,
            'yearly_price' => 5000,
            'product_limit' => 300,
            'user_limit' => 2,
            'invoice_limit_monthly' => 1000,
            'trial_days' => 0,
            'features' => ['৩০০টি পণ্য লিমিট', 'পিওএস ও থার্মাল রসিদ', 'বাকি খাতা', 'আয়-ব্যয় হিসাব', '২ জন ইউজার'],
            'is_active' => true,
        ]);

        $proPlan = Plan::create([
            'name' => 'প্রো / আনলিমিটেড',
            'slug' => 'pro',
            'description' => 'মাঝারি ও পাইকারি ব্যবসায়ের জন্য সম্পূর্ণ ফিচার',
            'monthly_price' => 800,
            'yearly_price' => 7500,
            'product_limit' => -1,
            'user_limit' => 5,
            'invoice_limit_monthly' => -1,
            'trial_days' => 0,
            'features' => ['আনলিমিটেড পণ্য', 'আনলিমিটেড ইনভয়েস', 'বাকি খাতা ও SMS তাগাদা', 'হালখাতা ও ইভেন্ট ম্যানেজমেন্ট', 'মহাজন ও ক্রয় চালান', 'লাভ-ক্ষতি বিস্তারিত রিপোর্ট', '৫ জন স্টাফ'],
            'is_active' => true,
        ]);

        // ২. সুপার অ্যাডমিন অ্যাকাউন্ট (মাস্টার অ্যাডমিন)
        User::create([
            'name' => 'সুপার অ্যাডমিন',
            'email' => 'admin@dokan.com',
            'phone' => '01700000000',
            'password' => Hash::make('password'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        // ৩. ডেমো বিজনেস (বিসমিল্লাহ জেনারেল স্টোর)
        $business = Business::create([
            'name' => 'বিসমিল্লাহ জেনারেল স্টোর',
            'slug' => 'bismillah-store',
            'phone' => '01811223344',
            'email' => 'store@bismillah.com',
            'address' => 'দোকান নং ১২, কাওরান বাজার, ঢাকা',
            'currency' => '৳',
            'invoice_footer' => 'আমাদের দোকান থেকে কেনাকাটা করার জন্য ধন্যবাদ। আবার আসবেন!',
            'is_active' => true,
        ]);

        // ৪. এই দোকানের জন্য প্রো সাবস্ক্রিপশন অ্যাক্টিভেশন (১ বছর মেয়াদ)
        Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'yearly',
            'price' => 7500,
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->addMonths(10),
            'status' => 'active',
            'payment_method' => 'bkash',
            'transaction_id' => 'BK99382109',
            'notes' => 'বাৎসরিক প্রো প্যাকেজ অ্যাক্টিভ',
        ]);

        // ৫. দোকানের মালিক, ম্যানেজার ও ক্যাশিয়ার ইউজার
        $owner = User::create([
            'business_id' => $business->id,
            'name' => 'মোহাম্মদ রফিকুল ইসলাম (মালিক)',
            'email' => 'owner@store.com',
            'phone' => '01811223344',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $manager = User::create([
            'business_id' => $business->id,
            'name' => 'মো. হাসিবুর রহমান (ম্যানেজার)',
            'email' => 'manager@store.com',
            'phone' => '01711223344',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        $cashier = User::create([
            'business_id' => $business->id,
            'name' => 'তানভীর হাসান (ক্যাশিয়ার)',
            'email' => 'cashier@store.com',
            'phone' => '01911223344',
            'password' => Hash::make('password'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        $cashier2 = User::create([
            'business_id' => $business->id,
            'name' => 'সাকিব আল মাহমুদ (সহকারী ক্যাশিয়ার)',
            'email' => 'cashier2@store.com',
            'phone' => '01611223344',
            'password' => Hash::make('password'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        // ৬. ক্যাটাগরি ও ব্র্যান্ড
        $catGroceries = Category::create(['business_id' => $business->id, 'name' => 'মুদি সামগ্রী', 'slug' => 'groceries']);
        $catDairy     = Category::create(['business_id' => $business->id, 'name' => 'দুধ ও ডেইরি', 'slug' => 'dairy']);
        $catBeverage  = Category::create(['business_id' => $business->id, 'name' => 'পানীয় ও জুস', 'slug' => 'beverage']);
        $catSnacks    = Category::create(['business_id' => $business->id, 'name' => 'বিস্কুট ও স্ন্যাক্স', 'slug' => 'snacks']);
        $catRiceDal   = Category::create(['business_id' => $business->id, 'name' => 'চাল ও ডাল', 'slug' => 'rice-dal']);
        $catPersonal  = Category::create(['business_id' => $business->id, 'name' => 'প্রসাধন ও সাবান', 'slug' => 'personal-care']);

        $brandTeer    = Brand::create(['business_id' => $business->id, 'name' => 'তীর (City Group)']);
        $brandPran    = Brand::create(['business_id' => $business->id, 'name' => 'প্রাণ (PRAN)']);
        $brandAarong  = Brand::create(['business_id' => $business->id, 'name' => 'আড়ং (Aarong)']);
        $brandOlympic = Brand::create(['business_id' => $business->id, 'name' => 'অলিম্পিক']);
        $brandSquare  = Brand::create(['business_id' => $business->id, 'name' => 'স্কয়ার (Square)']);
        $brandFresh   = Brand::create(['business_id' => $business->id, 'name' => 'ফ্রেশ (Meghna Group)']);

        // ৭. পণ্য তালিকা (১৮টি বাস্তবসম্মত বাংলাদেশি পণ্য)
        $productsData = [
            [
                'name' => 'তীর সয়াবিন তেল ১ লিটার',
                'code' => 'TEER-OIL-1L',
                'barcode' => '89411000101',
                'category_id' => $catGroceries->id,
                'brand_id' => $brandTeer->id,
                'cost_price' => 170.00,
                'selling_price' => 185.00,
                'stock_quantity' => 50.00,
                'alert_quantity' => 10.00,
                'unit' => 'বোতল',
            ],
            [
                'name' => 'তীর সয়াবিন তেল ৫ লিটার জার',
                'code' => 'TEER-OIL-5L',
                'barcode' => '89411000102',
                'category_id' => $catGroceries->id,
                'brand_id' => $brandTeer->id,
                'cost_price' => 840.00,
                'selling_price' => 900.00,
                'stock_quantity' => 25.00,
                'alert_quantity' => 5.00,
                'unit' => 'জার',
            ],
            [
                'name' => 'প্রাণ গুঁড়া দুধ ৫০০ গ্রাম',
                'code' => 'PRAN-MILK-500G',
                'barcode' => '89411000202',
                'category_id' => $catDairy->id,
                'brand_id' => $brandPran->id,
                'cost_price' => 380.00,
                'selling_price' => 420.00,
                'stock_quantity' => 30.00,
                'alert_quantity' => 8.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'অলিম্পিক এনার্জি প্লাস বিস্কুট',
                'code' => 'OLY-ENERGY-L',
                'barcode' => '89411000303',
                'category_id' => $catSnacks->id,
                'brand_id' => $brandOlympic->id,
                'cost_price' => 42.00,
                'selling_price' => 50.00,
                'stock_quantity' => 80.00,
                'alert_quantity' => 15.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'প্রাণ ফ্রুটিকা ম্যাংগো জুস ২৫০ মি.লি.',
                'code' => 'FRUTIKA-250',
                'barcode' => '89411000404',
                'category_id' => $catBeverage->id,
                'brand_id' => $brandPran->id,
                'cost_price' => 25.00,
                'selling_price' => 30.00,
                'stock_quantity' => 4.00, // লো-স্টক অ্যালার্ট যাতে দেখায়!
                'alert_quantity' => 12.00,
                'unit' => 'বোতল',
            ],
            [
                'name' => 'মিনিকেট চাল ২৫ কেজি বস্তা (তীর)',
                'code' => 'RICE-MINI-25KG',
                'barcode' => '89411000505',
                'category_id' => $catRiceDal->id,
                'brand_id' => $brandTeer->id,
                'cost_price' => 1700.00,
                'selling_price' => 1850.00,
                'stock_quantity' => 20.00,
                'alert_quantity' => 5.00,
                'unit' => 'বস্তা',
            ],
            [
                'name' => 'নাজিরশাইল প্রিমিয়াম চাল ২৫ কেজি',
                'code' => 'RICE-NAZIR-25KG',
                'barcode' => '89411000506',
                'category_id' => $catRiceDal->id,
                'brand_id' => $brandFresh->id,
                'cost_price' => 1950.00,
                'selling_price' => 2100.00,
                'stock_quantity' => 15.00,
                'alert_quantity' => 4.00,
                'unit' => 'বস্তা',
            ],
            [
                'name' => 'দেশি মসুর ডাল ১ কেজি',
                'code' => 'DAL-DESHI-1KG',
                'barcode' => '89411000507',
                'category_id' => $catRiceDal->id,
                'brand_id' => $brandFresh->id,
                'cost_price' => 125.00,
                'selling_price' => 140.00,
                'stock_quantity' => 40.00,
                'alert_quantity' => 10.00,
                'unit' => 'কেজি',
            ],
            [
                'name' => 'আড়ং ডেইরি মাখন ১০০ গ্রাম',
                'code' => 'AARONG-BTR-100G',
                'barcode' => '89411000606',
                'category_id' => $catDairy->id,
                'brand_id' => $brandAarong->id,
                'cost_price' => 110.00,
                'selling_price' => 130.00,
                'stock_quantity' => 18.00,
                'alert_quantity' => 5.00,
                'unit' => 'পিস',
            ],
            [
                'name' => 'আড়ং তরল দুধ ১ লিটার',
                'code' => 'AARONG-MILK-1L',
                'barcode' => '89411000607',
                'category_id' => $catDairy->id,
                'brand_id' => $brandAarong->id,
                'cost_price' => 82.00,
                'selling_price' => 90.00,
                'stock_quantity' => 22.00,
                'alert_quantity' => 6.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'অলিম্পিক লেক্সাস বিস্কুট',
                'code' => 'OLY-LEXUS-200G',
                'barcode' => '89411000308',
                'category_id' => $catSnacks->id,
                'brand_id' => $brandOlympic->id,
                'cost_price' => 45.00,
                'selling_price' => 55.00,
                'stock_quantity' => 55.00,
                'alert_quantity' => 10.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'প্রাণ সস ৩৫০ গ্রাম',
                'code' => 'PRAN-SAUCE-350',
                'barcode' => '89411000209',
                'category_id' => $catGroceries->id,
                'brand_id' => $brandPran->id,
                'cost_price' => 85.00,
                'selling_price' => 100.00,
                'stock_quantity' => 35.00,
                'alert_quantity' => 8.00,
                'unit' => 'বোতল',
            ],
            [
                'name' => 'লাইফবয় টোটাল সাবান ১০০ গ্রাম',
                'code' => 'LIFEBOY-100G',
                'barcode' => '89411000710',
                'category_id' => $catPersonal->id,
                'brand_id' => $brandSquare->id,
                'cost_price' => 48.00,
                'selling_price' => 55.00,
                'stock_quantity' => 70.00,
                'alert_quantity' => 15.00,
                'unit' => 'পিস',
            ],
            [
                'name' => 'হুইল ডিটারজেন্ট পাউডার ১ কেজি',
                'code' => 'WHEEL-1KG',
                'barcode' => '89411000711',
                'category_id' => $catPersonal->id,
                'brand_id' => $brandSquare->id,
                'cost_price' => 118.00,
                'selling_price' => 135.00,
                'stock_quantity' => 35.00,
                'alert_quantity' => 8.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'ফ্রেশ পরিশোধিত চিনি ১ কেজি',
                'code' => 'FRESH-SUGAR-1KG',
                'barcode' => '89411000812',
                'category_id' => $catGroceries->id,
                'brand_id' => $brandFresh->id,
                'cost_price' => 125.00,
                'selling_price' => 135.00,
                'stock_quantity' => 45.00,
                'alert_quantity' => 10.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'ফ্রেশ আয়োডিনযুক্ত লবণ ১ কেজি',
                'code' => 'FRESH-SALT-1KG',
                'barcode' => '89411000813',
                'category_id' => $catGroceries->id,
                'brand_id' => $brandFresh->id,
                'cost_price' => 35.00,
                'selling_price' => 42.00,
                'stock_quantity' => 60.00,
                'alert_quantity' => 15.00,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'প্রাণ লাচ্ছি ২০০ মি.লি.',
                'code' => 'PRAN-LACCHI-200',
                'barcode' => '89411000214',
                'category_id' => $catBeverage->id,
                'brand_id' => $brandPran->id,
                'cost_price' => 22.00,
                'selling_price' => 28.00,
                'stock_quantity' => 3.00, // লো স্টক
                'alert_quantity' => 10.00,
                'expiry_date' => now()->addDays(10)->toDateString(),
                'expiry_alert_days' => 30,
                'unit' => 'প্যাকেট',
            ],
            [
                'name' => 'অলিম্পিক চকো পাই',
                'code' => 'OLY-CHOCO-PIE',
                'barcode' => '89411000315',
                'category_id' => $catSnacks->id,
                'brand_id' => $brandOlympic->id,
                'cost_price' => 16.00,
                'selling_price' => 20.00,
                'stock_quantity' => 100.00,
                'alert_quantity' => 20.00,
                'expiry_date' => now()->addDays(120)->toDateString(),
                'expiry_alert_days' => 30,
                'unit' => 'পিস',
            ],
        ];

        $createdProducts = [];
        foreach ($productsData as $p) {
            $createdProducts[] = Product::create(array_merge($p, ['business_id' => $business->id]));
        }

        // ৮. কাস্টমার ও বাকি খাতা (১৪ জন কাস্টমার)
        $customersData = [
            ['name' => 'সাধারণ ক্যাশ গ্রাহক (Walk-in)', 'phone' => 'N/A', 'address' => 'কাউন্টার ক্যাশ', 'total_due' => 0],
            ['name' => 'মো. কামাল হোসেন (বাড়িওয়ালা)', 'phone' => '01712345678', 'address' => 'বাড়ি #১৪, রোড #৫, কাওরান বাজার', 'total_due' => 1850.00],
            ['name' => 'আবুল কালাম আজাদ (হোটেল ব্যবসায়ী)', 'phone' => '01898765432', 'address' => 'হোটেল ধানসিঁড়ি, মোড় বাজার', 'total_due' => 4200.00],
            ['name' => 'মো. নাজমুল হুদা', 'phone' => '01723456789', 'address' => 'ফ্ল্যাট ৪বি, গ্রিন ভিউ অ্যাপার্টমেন্ট', 'total_due' => 750.00],
            ['name' => 'ফারহানা আক্তার মিলি', 'phone' => '01934567890', 'address' => 'রোড ৩, ধানমন্ডি', 'total_due' => 1200.00],
            ['name' => 'মো. রফিক আহমেদ', 'phone' => '01845678901', 'address' => 'কাওরান বাজার কাঁচাবাজার গলি', 'total_due' => 3100.00],
            ['name' => 'সুমন মিয়া (চায়ের দোকানদার)', 'phone' => '01656789012', 'address' => 'মোড় সংলগ্ন দোকান', 'total_due' => 850.00],
            ['name' => 'কবির হোসেন (মুদি ক্রেতা)', 'phone' => '01767890123', 'address' => 'বাগানবাড়ি গলি', 'total_due' => 0.00],
            ['name' => 'মো. জাহাঙ্গীর আলম', 'phone' => '01878901234', 'address' => 'প্লট ৮, তেজকুনীপাড়া', 'total_due' => 2450.00],
            ['name' => 'শাহনাজ বেগম', 'phone' => '01989012345', 'address' => 'বাড়ি ২৩, ফার্মগেট', 'total_due' => 600.00],
            ['name' => 'মো. আনোয়ার সাদাত', 'phone' => '01590123456', 'address' => 'তেজগাঁও স্টেশন রোড', 'total_due' => 0.00],
            ['name' => 'মোর্শেদ আলম (রেস্তোরাঁ)', 'phone' => '01701234567', 'address' => 'বিসমিল্লাহ ফুড প্যালেস', 'total_due' => 5600.00],
            ['name' => 'তারেক মাহমুদ', 'phone' => '01812345670', 'address' => 'কাওরান বাজার ঢাকা', 'total_due' => 950.00],
            ['name' => 'সুলতানা রাজিয়া', 'phone' => '01923456781', 'address' => 'গ্রিন রোড, ঢাকা', 'total_due' => 0.00],
        ];

        $createdCustomers = [];
        foreach ($customersData as $cd) {
            $createdCustomers[] = Customer::create(array_merge($cd, ['business_id' => $business->id]));
        }

        // ৯. সাপ্লায়ার ও মহাজন (৬ জন)
        $suppliersData = [
            ['name' => 'মেসার্স সিটি ট্রেডার্স', 'company_name' => 'সিটি গ্রুপ ডিস্ট্রিবিউটর', 'phone' => '01755667788', 'address' => 'মৌলভীবাজার, ঢাকা', 'total_payable' => 12500.00],
            ['name' => 'প্রাণ-আরএফএল সেলস পয়েন্ট', 'company_name' => 'প্রাণ ডিস্ট্রিবিউশন লিমিটেড', 'phone' => '01955443322', 'address' => 'তেজগাঁও শিল্প এলাকা', 'total_payable' => 6400.00],
            ['name' => 'মেঘনা ফ্রেশ এজেন্সিজ', 'company_name' => 'মেঘনা গ্রুপ অব ইন্ডাস্ট্রিজ', 'phone' => '01833445566', 'address' => 'নারায়ণগঞ্জ ডিপো', 'total_payable' => 9200.00],
            ['name' => 'স্কয়ার কনজিউমার কেয়ার', 'company_name' => 'স্কয়ার টয়লেট্রিজ লিমিটেড', 'phone' => '01722334455', 'address' => 'উত্তরা সেক্টর ৭', 'total_payable' => 3800.00],
            ['name' => 'অলিম্পিক ইন্ডাস্ট্রিজ ডিলারশিপ', 'company_name' => 'অলিম্পিক ডিস্ট্রিবিউশন ঢাকা', 'phone' => '01644556677', 'address' => 'কাঁচপুর ডিপো', 'total_payable' => 4500.00],
            ['name' => 'আড়ং ডেইরি মিল্ক সাপ্লাই', 'company_name' => 'ব্র্যাক ডেইরি অ্যান্ড ফুড', 'phone' => '01966778899', 'address' => 'আড়ং সেন্টার, গুলশান', 'total_payable' => 5200.00],
        ];

        $createdSuppliers = [];
        foreach ($suppliersData as $sd) {
            $createdSuppliers[] = Supplier::create(array_merge($sd, ['business_id' => $business->id]));
        }

        // ১০. ক্রয় চালান ও ক্রয় আইটেমসমূহ (১০টি ক্রয় চালান)
        for ($i = 1; $i <= 10; $i++) {
            $sup = $createdSuppliers[($i - 1) % count($createdSuppliers)];
            $pDate = now()->subDays(28 - ($i * 2));
            $pNo = 'PUR-' . $pDate->format('Ymd') . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);

            // ২-৩টি প্রোডাক্ট সিলেক্ট
            $prod1 = $createdProducts[($i * 2) % count($createdProducts)];
            $prod2 = $createdProducts[($i * 2 + 1) % count($createdProducts)];
            $qty1 = rand(10, 30);
            $qty2 = rand(15, 40);
            $subtotal1 = $qty1 * $prod1->cost_price;
            $subtotal2 = $qty2 * $prod2->cost_price;
            $totalAmount = $subtotal1 + $subtotal2;
            $isPaid = ($i % 3 === 0);
            $paidAmount = $isPaid ? $totalAmount : round($totalAmount * 0.7, -2);
            $dueAmount = $totalAmount - $paidAmount;

            $purchase = Purchase::create([
                'business_id' => $business->id,
                'supplier_id' => $sup->id,
                'user_id' => $owner->id,
                'purchase_no' => $pNo,
                'date' => $pDate->format('Y-m-d'),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_method' => 'cash',
                'notes' => 'চালান নম্বর #' . rand(1000, 9999) . ' অনুযায়ী ক্রয়',
            ]);

            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $prod1->id,
                'quantity' => $qty1,
                'unit_cost' => $prod1->cost_price,
                'subtotal' => $subtotal1,
            ]);

            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => $prod2->id,
                'quantity' => $qty2,
                'unit_cost' => $prod2->cost_price,
                'subtotal' => $subtotal2,
            ]);
        }

        // ১১. বিক্রয় চালান ও আইটেমসমূহ (১৮টি বিক্রয় চালান - গত ৩০ দিনের)
        $paymentMethods = ['cash', 'bkash', 'nagad', 'bank'];
        for ($i = 1; $i <= 18; $i++) {
            $cust = $createdCustomers[$i % count($createdCustomers)];
            $sDate = now()->subDays(28 - (int) ($i * 1.5));
            $invNo = 'INV-' . $sDate->format('Ymd') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT);
            $seller = ($i % 2 === 0) ? $cashier : $owner;

            // ২-৩টি আইটেম
            $itemCount = rand(1, 3);
            $saleItemsData = [];
            $subtotal = 0;

            for ($j = 0; $j < $itemCount; $j++) {
                $pIndex = ($i * 3 + $j) % count($createdProducts);
                $p = $createdProducts[$pIndex];
                $qty = rand(1, 4);
                $itemSub = $qty * $p->selling_price;
                $subtotal += $itemSub;

                $saleItemsData[] = [
                    'product_id' => $p->id,
                    'quantity' => $qty,
                    'unit_cost' => $p->cost_price,
                    'unit_price' => $p->selling_price,
                    'subtotal' => $itemSub,
                ];
            }

            $discount = ($i % 4 === 0) ? 20.00 : 0.00;
            $grandTotal = max(0, $subtotal - $discount);
            
            // পেমেন্ট ক্যালকুলেশন
            $hasDue = ($i % 3 === 0 && $cust->name !== 'সাধারণ ক্যাশ গ্রাহক (Walk-in)');
            $paid = $hasDue ? round($grandTotal * 0.5, 0) : $grandTotal;
            $due = $grandTotal - $paid;
            $payType = $hasDue ? 'due' : $paymentMethods[$i % count($paymentMethods)];

            $sale = Sale::create([
                'business_id' => $business->id,
                'customer_id' => $cust->id,
                'user_id' => $seller->id,
                'invoice_no' => $invNo,
                'date' => $sDate->format('Y-m-d'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0.00,
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_type' => $payType,
                'status' => 'completed',
                'created_at' => $sDate->setTime(rand(9, 21), rand(0, 59)),
                'updated_at' => $sDate,
            ]);

            foreach ($saleItemsData as $si) {
                SaleItem::create(array_merge($si, ['sale_id' => $sale->id]));
            }
        }

        // ১২. কাস্টমার বাকি আদায়ের পেমেন্ট রেকর্ড (১০টি পেমেন্ট)
        for ($i = 1; $i <= 10; $i++) {
            $custWithDue = $createdCustomers[($i % 10) + 1]; // walk-in বাদে
            $payDate = now()->subDays(25 - ($i * 2));
            $amt = rand(3, 15) * 100;

            CustomerPayment::create([
                'business_id' => $business->id,
                'customer_id' => $custWithDue->id,
                'user_id' => $cashier->id,
                'amount' => $amt,
                'payment_date' => $payDate->format('Y-m-d'),
                'payment_method' => $paymentMethods[$i % count($paymentMethods)],
                'transaction_id' => 'TRX' . rand(100000, 999999),
                'note' => 'কাউন্টার থেকে নগদ জমা নেওয়া হয়েছে',
            ]);
        }

        // ১৩. খরচের ক্যাটাগরি ও খরচসমূহ (১৬টি খরচ)
        $expRent        = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'দোকান ভাড়া']);
        $expElectricity = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'বিদ্যুৎ বিল']);
        $expSnacks      = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'চা-নাস্তা ও আপ্যায়ন']);
        $expSalary      = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'কর্মচারীর বেতন']);
        $expTransport   = ExpenseCategory::create(['business_id' => $business->id, 'name' => 'যাতায়াত ও পরিবহন']);

        $expensesData = [
            ['cat' => $expElectricity, 'title' => 'চলতি মাসের বিদ্যুৎ বিল পরিশোধ', 'amount' => 1450.00, 'days_ago' => 25, 'method' => 'bkash', 'note' => 'ডিপিডিসি প্রিপেইড মিটার রিচার্জ'],
            ['cat' => $expRent, 'title' => 'দোকানের মাসিক অগ্রিম ভাড়া', 'amount' => 15000.00, 'days_ago' => 24, 'method' => 'bank', 'note' => 'মার্কেট মালিক সমিতিকে পরিশোধ'],
            ['cat' => $expSalary, 'title' => 'ক্যাশিয়ার তানভীরের অগ্রিম বেতন', 'amount' => 5000.00, 'days_ago' => 20, 'method' => 'cash', 'note' => 'ক্যাশিয়ারকে বেতন বাবদ প্রদান'],
            ['cat' => $expSnacks, 'title' => 'দোকানের মেহমানদারি ও চা-বিস্কুট', 'amount' => 180.00, 'days_ago' => 18, 'method' => 'cash', 'note' => 'চা দোকানদার মোতালেবের বিল'],
            ['cat' => $expTransport, 'title' => 'মৌলভীবাজার থেকে মালামাল আনয়ন ভ্যান ভাড়া', 'amount' => 450.00, 'days_ago' => 16, 'method' => 'cash', 'note' => 'তেল ও ডাল পরিবহনের ভ্যান ভাড়া'],
            ['cat' => $expSnacks, 'title' => 'বিকেলের নাস্তা ও পানি ফিল্টার ক্রয়', 'amount' => 220.00, 'days_ago' => 14, 'method' => 'cash', 'note' => 'কর্মচারীদের নাস্তা'],
            ['cat' => $expElectricity, 'title' => 'দোকানের নতুন এলইডি টিউবলাইট ক্রয়', 'amount' => 380.00, 'days_ago' => 12, 'method' => 'cash', 'note' => 'কাউন্টারের লাইট পরিবর্তন'],
            ['cat' => $expTransport, 'title' => 'পাইকারি বাজার পিকআপ ভাড়া', 'amount' => 700.00, 'days_ago' => 10, 'method' => 'cash', 'note' => 'চাল ও চিনি ডেলিভারি'],
            ['cat' => $expSnacks, 'title' => 'কাস্টমার আপ্যায়ন ও চা খরচ', 'amount' => 150.00, 'days_ago' => 8, 'method' => 'cash', 'note' => 'চা দোকান বিল'],
            ['cat' => $expElectricity, 'title' => 'বিদ্যুৎ বিলের অতিরিক্ত মিটার রিচার্জ', 'amount' => 500.00, 'days_ago' => 6, 'method' => 'bkash', 'note' => 'অনলাইন বিকাশ রিচার্জ'],
            ['cat' => $expTransport, 'title' => 'স্থানীয় কুরিয়ার সার্ভিস ডেলিভারি চার্জ', 'amount' => 250.00, 'days_ago' => 5, 'method' => 'nagad', 'note' => 'পার্সেল আনা'],
            ['cat' => $expSnacks, 'title' => 'দৈনিক চা-বিস্কুট খরচ', 'amount' => 120.00, 'days_ago' => 4, 'method' => 'cash', 'note' => 'কাউন্টার ক্যাশ থেকে'],
            ['cat' => $expSalary, 'title' => 'দোকান ঝাড়ুদার ও ক্লিনিং বিল', 'amount' => 800.00, 'days_ago' => 3, 'method' => 'cash', 'note' => 'মার্কেট ক্লিনার রহিম'],
            ['cat' => $expSnacks, 'title' => 'বিকেলের চা ও সিঙ্গারা', 'amount' => 160.00, 'days_ago' => 2, 'method' => 'cash', 'note' => 'কাউন্টার খরচ'],
            ['cat' => $expTransport, 'title' => 'রিকশা ও যাতায়াত খরচ', 'amount' => 100.00, 'days_ago' => 1, 'method' => 'cash', 'note' => 'ব্যাংক ডিপোজিট করতে যাওয়া'],
            ['cat' => $expSnacks, 'title' => 'আজকের দোকানের চা-নাস্তা খরচ', 'amount' => 140.00, 'days_ago' => 0, 'method' => 'cash', 'note' => 'আজকের কাউন্টার ক্যাশ খরচ'],
        ];

        foreach ($expensesData as $ed) {
            Expense::create([
                'business_id' => $business->id,
                'expense_category_id' => $ed['cat']->id,
                'user_id' => $owner->id,
                'title' => $ed['title'],
                'amount' => $ed['amount'],
                'date' => now()->subDays($ed['days_ago'])->format('Y-m-d'),
                'payment_method' => $ed['method'],
                'note' => $ed['note'],
            ]);
        }

        // ১৪. হালখাতা ইভেন্ট, গ্রাহক, টেমপ্লেট, যোগাযোগ লগ ও হালখাতা পেমেন্ট
        $activeEvent = HalakhataEvent::create([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'name' => 'পহেলা বৈশাখ হালখাতা ১৪৩৪',
            'event_date' => now()->format('Y-m-d'),
            'description' => 'বাংলা নববর্ষ উপলক্ষে পুরোনো বাকি হিসাব নিষ্পত্তি ও মিষ্টিমুখ অনুষ্ঠান।',
            'target_amount' => 50000.00,
            'status' => 'active',
        ]);

        HalakhataEvent::create([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'name' => 'বাৎসরিক পাইকারি হালখাতা',
            'event_date' => now()->addDays(30)->format('Y-m-d'),
            'description' => 'আগামী মাসের বিশেষ হালখাতা ও ক্রেতা সম্মাননা।',
            'target_amount' => 80000.00,
            'status' => 'upcoming',
        ]);

        $smsInviteTpl = HalakhataTemplate::create([
            'business_id' => $business->id,
            'type' => 'sms',
            'title' => 'হালখাতা আমন্ত্রণ',
            'subject' => null,
            'body' => 'প্রিয় {নাম}, {দোকান}-এর পক্ষ থেকে "{ইভেন্ট}" ({তারিখ}) উপলক্ষে আপনাকে আন্তরিক আমন্ত্রণ! আপনার বর্তমান বাকি {বাকি} টাকা। শুভ হালখাতা!',
            'is_default' => true,
        ]);

        HalakhataTemplate::create([
            'business_id' => $business->id,
            'type' => 'sms',
            'title' => 'বাকি পরিশোধ রিমাইন্ডার',
            'subject' => null,
            'body' => 'সম্মানিত {নাম}, {দোকান}-এ আপনার মোট বাকি {বাকি} টাকা। অনুগ্রহ করে সুবিধামতো পরিশোধ করার অনুরোধ রইলো। ধন্যবাদ।',
            'is_default' => true,
        ]);

        HalakhataTemplate::create([
            'business_id' => $business->id,
            'type' => 'email',
            'title' => 'হালখাতা আমন্ত্রণপত্র (ইমেইল)',
            'subject' => '{দোকান} - শুভ হালখাতা ও বাকি হিসাব হালনাগাদ',
            'body' => "প্রিয় {নাম},\n\nনতুন বছরের শুভেচ্ছা! আমাদের \"{ইভেন্ট}\" অনুষ্ঠান {তারিখ} তারিখে অনুষ্ঠিত হচ্ছে। আপনার বর্তমান বকেয়া: {বাকি} টাকা।\n\nশুভেচ্ছান্তে,\n{দোকান}",
            'is_default' => true,
        ]);

        for ($idx = 1; $idx <= 6; $idx++) {
            if (!isset($createdCustomers[$idx])) {
                continue;
            }
            $cust = $createdCustomers[$idx];
            $paidInEvent = ($idx <= 2) ? 500.00 : 0.00;

            HalakhataEventCustomer::create([
                'business_id' => $business->id,
                'halakhata_event_id' => $activeEvent->id,
                'customer_id' => $cust->id,
                'initial_due' => (float) $cust->total_due + $paidInEvent,
                'paid_amount' => $paidInEvent,
                'invitation_status' => $paidInEvent > 0 ? 'attended' : 'invited',
                'notes' => 'ডেমো হালখাতা গ্রাহক',
            ]);

            if ($paidInEvent > 0) {
                CustomerPayment::create([
                    'business_id' => $business->id,
                    'customer_id' => $cust->id,
                    'user_id' => $owner->id,
                    'halakhata_event_id' => $activeEvent->id,
                    'amount' => $paidInEvent,
                    'payment_date' => now()->format('Y-m-d'),
                    'payment_method' => 'cash',
                    'transaction_id' => 'HK' . rand(10000, 99999),
                    'note' => 'হালখাতা অনুষ্ঠানে আদায়',
                ]);
            }

            HalakhataCommLog::create([
                'business_id' => $business->id,
                'halakhata_event_id' => $activeEvent->id,
                'customer_id' => $cust->id,
                'user_id' => $owner->id,
                'template_id' => $smsInviteTpl->id,
                'channel' => $idx % 2 === 0 ? 'call' : 'sms',
                'recipient' => $cust->phone,
                'message' => $idx % 2 === 0 ? 'ফোনে হালখাতার দাওয়াত দেওয়া হয়েছে।' : "প্রিয় {$cust->name}, পহেলা বৈশাখ হালখাতায় আমন্ত্রণ!",
                'status' => $idx % 2 === 0 ? 'completed' : 'sent',
                'sent_at' => now()->subHours($idx),
            ]);
        }
    }
}