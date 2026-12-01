<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            abort(403, 'পিওএস বিক্রয় কাউন্টারে প্রবেশের অনুমতি আপনার নেই।');
        }

        $categories = Category::all();
        $customers = Customer::orderBy('name')->get();
        $products = Product::where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->latest()
            ->take(30)
            ->get();

        return view('pos.index', compact('categories', 'customers', 'products'));
    }

    public function search(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['error' => 'অনুমতি নেই'], 403);
        }

        $term = trim($request->get('term', ''));
        $categoryId = $request->get('category_id');

        $query = Product::where('is_active', true);

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (empty($term)) {
            return response()->json($query->take(30)->get());
        }

        // বারকোড হুবহু মিলে গেলে দ্রুত রিটার্ন করা
        $exactBarcode = (clone $query)->where('barcode', $term)->first();
        if ($exactBarcode) {
            return response()->json([$exactBarcode]);
        }

        // সার্চ টার্মকে শব্দে (Tokens) ভাগ করা
        $words = preg_split('/[\s,\-_]+/', $term);
        $words = array_values(array_filter($words, fn($w) => strlen(trim($w)) > 0));

        if (empty($words)) {
            return response()->json($query->take(30)->get());
        }

        $allTokenVariants = [];
        foreach ($words as $word) {
            $allTokenVariants[] = $this->generateSearchVariants($word);
        }

        // ১ম ধাপ: প্রতিটি শব্দের ভ্যারিয়েন্ট অবশ্যই ম্যাচ করতে হবে (Multi-word Fuzzy %like% AND Query)
        $strictQuery = clone $query;
        $strictQuery->where(function ($q) use ($allTokenVariants) {
            foreach ($allTokenVariants as $variants) {
                $q->where(function ($subQ) use ($variants) {
                    foreach ($variants as $v) {
                        $subQ->orWhere('name', 'like', "%{$v}%")
                             ->orWhere('code', 'like', "%{$v}%");

                        // শুধুমাত্র দীর্ঘ কোড বা বারকোড হলে বারকোডে আংশিক মিল খোঁজা হবে (যাতে ১ বা ৫ এর মতো সংখ্যা বারকোডে ম্যাচ না করে)
                        if (strlen($v) >= 4) {
                            $subQ->orWhere('barcode', 'like', "%{$v}%");
                        }
                    }
                });
            }
        });

        $products = $strictQuery->take(30)->get();

        // ২য় ধাপ: যদি একাধিক শব্দের ক্ষেত্রে কোন ফলাফল না পাওয়া যায়, তবে যেকোনো শব্দ ম্যাচ করলেও দেখাবে (Fallback OR)
        if ($products->isEmpty() && count($words) > 1) {
            $fallbackQuery = clone $query;
            $fallbackQuery->where(function ($q) use ($allTokenVariants) {
                foreach ($allTokenVariants as $variants) {
                    foreach ($variants as $v) {
                        $q->orWhere('name', 'like', "%{$v}%")
                          ->orWhere('code', 'like', "%{$v}%");

                        if (strlen($v) >= 4) {
                            $q->orWhere('barcode', 'like', "%{$v}%");
                        }
                    }
                }
            });
            $products = $fallbackQuery->take(30)->get();
        }

        return response()->json($products);
    }

    /**
     * সার্চ শব্দের জন্য বাংলা, ইংরেজি, সংখ্যা ও ফোনেটিক ভ্যারিয়েন্ট তৈরি করা
     */
    protected function generateSearchVariants(string $word): array
    {
        $word = trim($word);
        if ($word === '') {
            return [];
        }

        $variants = [$word];
        $lower = mb_strtolower($word);
        if ($lower !== $word) {
            $variants[] = $lower;
        }

        // ১. ইংরেজি ও বাংলা সংখ্যার রূপান্তর (e.g. 1 <-> ১, 5 <-> ৫)
        $enToBnNums = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
        $bnToEnNums = array_flip($enToBnNums);

        $bnNum = strtr($word, $enToBnNums);
        if ($bnNum !== $word) {
            $variants[] = $bnNum;
        }
        $enNum = strtr($word, $bnToEnNums);
        if ($enNum !== $word) {
            $variants[] = $enNum;
        }

        // ২. যদি সংখ্যার সাথে ইউনিট যুক্ত থাকে (যেমন: 1l, 5l, 1kg, 25kg, 500g, 250ml)
        if (preg_match('/^(\d+)([a-zA-Z]+)$/', $lower, $matches)) {
            $num = $matches[1];
            $unit = $matches[2];
            $bnDigit = strtr($num, $enToBnNums);
            $variants[] = $num;
            $variants[] = $bnDigit;

            $unitMap = [
                'l' => ['লিটার'], 'ltr' => ['লিটার'], 'liter' => ['লিটার'], 'litre' => ['লিটার'],
                'kg' => ['কেজি'], 'kilo' => ['কেজি'],
                'g' => ['গ্রাম'], 'gm' => ['গ্রাম'], 'gram' => ['গ্রাম'],
                'ml' => ['মি.লি.', 'মিলি'],
            ];

            if (isset($unitMap[$unit])) {
                foreach ($unitMap[$unit] as $uBn) {
                    $variants[] = $num . ' ' . $uBn;
                    $variants[] = $bnDigit . ' ' . $uBn;
                }
            }
        }

        // ৩. বাংলা ক্যারেক্টার নরমালাইজেশন (য় <-> য়, ড় <-> ড়, ঢ় <-> ঢ়)
        if (str_contains($word, 'য়')) $variants[] = str_replace('য়', 'য়', $word);
        if (str_contains($word, 'য়')) $variants[] = str_replace('য়', 'য়', $word);
        if (str_contains($word, 'ড়')) $variants[] = str_replace('ড়', 'ড়', $word);
        if (str_contains($word, 'ড়')) $variants[] = str_replace('ড়', 'ড়', $word);
        if (str_contains($word, 'ঢ়')) $variants[] = str_replace('ঢ়', 'ঢ়', $word);
        if (str_contains($word, 'ঢ়')) $variants[] = str_replace('ঢ়', 'ঢ়', $word);

        // ৪. জনপ্রিয় বাংলা ও বাংলিশ (Banglish/English) গ্রোসারি ও ব্র্যান্ড ডিকশনারি
        $dictionary = $this->getBanglishDictionary();
        if (isset($dictionary[$lower])) {
            $variants = array_merge($variants, $dictionary[$lower]);
        }

        // ৫. সাধারণ বাংলিশ-টু-বাংলা ফোনেটিক ট্রান্সলিটারেশন (Generic Phonetic Conversion)
        if (preg_match('/^[a-z]+$/i', $word)) {
            $phonetic = $this->transliterateBanglishToBengali($lower);
            if (!empty($phonetic)) {
                $variants[] = $phonetic;
                // ত ও ট অদলবদল (e.g. biskut -> বিস্কুট/বিস্কুত)
                if (str_contains($phonetic, 'ত')) $variants[] = str_replace('ত', 'ট', $phonetic);
                if (str_contains($phonetic, 'ট')) $variants[] = str_replace('ট', 'ত', $phonetic);
                // দ ও ড অদলবদল (e.g. dal -> ডাল/দাল)
                if (str_contains($phonetic, 'দ')) $variants[] = str_replace('দ', 'ড', $phonetic);
                if (str_contains($phonetic, 'ড')) $variants[] = str_replace('ড', 'দ', $phonetic);
                // স ও শ অদলবদল
                if (str_contains($phonetic, 'স')) $variants[] = str_replace('স', 'শ', $phonetic);
                if (str_contains($phonetic, 'শ')) $variants[] = str_replace('শ', 'স', $phonetic);
                // ন ও ণ অদলবদল
                if (str_contains($phonetic, 'ন')) $variants[] = str_replace('ন', 'ণ', $phonetic);
            }
        }

        return array_values(array_unique(array_filter($variants, fn($v) => strlen(trim($v)) > 0)));
    }

    /**
     * বাংলিশ ও ইংরেজি শব্দের বাংলা প্রতিশব্দ ডিকশনারি
     */
    protected function getBanglishDictionary(): array
    {
        return [
            // তেল ও ঘি
            'soyabin' => ['সয়াবিন', 'সয়াবিন'],
            'soyabean' => ['সয়াবিন', 'সয়াবিন'],
            'sobin' => ['সয়াবিন', 'সয়াবিন'],
            'soabin' => ['সয়াবিন', 'সয়াবিন'],
            'tel' => ['তেল'],
            'tail' => ['তেল'],
            'toil' => ['তেল'],
            'oil' => ['তেল', 'অয়েল'],
            'teer' => ['তীর', 'তির'],
            'tir' => ['তীর', 'তির'],
            'rupchanda' => ['রূপচাঁদা', 'রুপচাদা'],
            'roopchanda' => ['রূপচাঁদা', 'রুপচাদা'],
            'radhuni' => ['রাঁধুনী', 'রাধুনী'],
            'shorisha' => ['সরিষা'],
            'sorisha' => ['সরিষা'],
            'mustard' => ['সরিষা'],
            'ghee' => ['ঘি'],
            'ghi' => ['ঘি'],
            'dalda' => ['ডালডা'],

            // চাল, ডাল, চিনি ও আটা
            'chal' => ['চাল'],
            'chaal' => ['চাল'],
            'rice' => ['চাল'],
            'miniket' => ['মিনিকেট'],
            'minikat' => ['মিনিকেট'],
            'nazir' => ['নাজির', 'নাজিরশাইল'],
            'nazirshail' => ['নাজিরশাইল'],
            'polao' => ['পোলাও'],
            'chinigura' => ['চিনিগুঁড়া', 'চিনিগুড়া'],
            'basmati' => ['বাসমতী', 'বাসমতি'],
            'dal' => ['ডাল', 'দাল'],
            'daal' => ['ডাল', 'দাল'],
            'mosur' => ['মসুর'],
            'masur' => ['মসুর'],
            'mug' => ['মুগ'],
            'chola' => ['ছোলা'],
            'but' => ['বুট'],
            'chini' => ['চিনি'],
            'sugar' => ['চিনি'],
            'lobon' => ['লবণ', 'লবন'],
            'laban' => ['লবণ', 'লবন'],
            'salt' => ['লবণ', 'লবন'],
            'ata' => ['আটা'],
            'atta' => ['আটা'],
            'flour' => ['আটা', 'ময়দা'],
            'moida' => ['ময়দা', 'ময়দা'],
            'maida' => ['ময়দা', 'ময়দা'],
            'suji' => ['সুজি'],

            // দুধ, বেকারি ও বিস্কুট
            'pran' => ['প্রাণ', 'প্রান'],
            'dudh' => ['দুধ'],
            'dud' => ['দুধ'],
            'milk' => ['দুধ', 'মিল্ক'],
            'powder' => ['পাউডার'],
            'gura' => ['গুঁড়া', 'গুঁড়া', 'গুড়া'],
            'tarol' => ['তরল'],
            'liquid' => ['তরল'],
            'aarong' => ['আড়ং', 'আড়ং'],
            'arong' => ['আড়ং', 'আড়ং'],
            'makhan' => ['মাখন'],
            'butter' => ['মাখন', 'বাটার'],
            'olympic' => ['অলিম্পিক'],
            'energy' => ['এনার্জি'],
            'plus' => ['প্লাস'],
            'lexus' => ['লেক্সাস'],
            'biscuit' => ['বিস্কুট', 'বিস্কিট'],
            'biscut' => ['বিস্কুট', 'বিস্কিট'],
            'biskut' => ['বিস্কুট', 'বিস্কিট'],
            'cookie' => ['কুকিজ'],
            'toast' => ['টোস্ট'],
            'cake' => ['কেক'],
            'bread' => ['পাউরুটি', 'রুটি'],
            'lacchi' => ['লাচ্ছি'],
            'lachi' => ['লাচ্ছি'],
            'choco' => ['চকো'],
            'pie' => ['পাই'],

            // মসলা ও কাঁচাবাজার
            'morich' => ['মরিচ'],
            'chilli' => ['মরিচ'],
            'holud' => ['হলুদ'],
            'halud' => ['হলুদ'],
            'dhonia' => ['ধনিয়া', 'ধনে'],
            'jeera' => ['জিরা'],
            'jira' => ['জিরা'],
            'ada' => ['আদা'],
            'ginger' => ['আদা'],
            'roshun' => ['রসুন'],
            'garlic' => ['রসুন'],
            'peyaj' => ['পেঁয়াজ', 'পেয়াজ', 'পিয়াজ'],
            'onion' => ['পেঁয়াজ', 'পেয়াজ'],
            'alu' => ['আলু'],
            'potato' => ['আলু'],
            'dim' => ['ডিম'],
            'egg' => ['ডিম'],
            'sauce' => ['সস'],
            'sos' => ['সস'],

            // সাবান, ডিটারজেন্ট ও টয়লেট্রিজ
            'lifeboy' => ['লাইফবয়', 'লাইফবয়'],
            'lifebuoy' => ['লাইফবয়', 'লাইফবয়'],
            'saban' => ['সাবান'],
            'shaban' => ['সাবান'],
            'soap' => ['সাবান'],
            'wheel' => ['হুইল'],
            'detergent' => ['ডিটারজেন্ট'],
            'fresh' => ['ফ্রেশ'],
            'rin' => ['রিন'],
            'surf' => ['সার্ফ'],
            'tide' => ['টাইড'],
            'harpic' => ['হারপিক'],
            'shampoo' => ['শ্যাম্পু'],
            'shampu' => ['শ্যাম্পু'],
            'paste' => ['পেস্ট'],
            'colgate' => ['কোলগেট'],

            // বেভারেজ ও স্ন্যাক্স
            'cha' => ['চা'],
            'tea' => ['চা'],
            'coffee' => ['কফি'],
            'pani' => ['পানি'],
            'water' => ['পানি'],
            'juice' => ['জুস'],
            'jus' => ['জুস'],
            'frutika' => ['ফ্রুটিকা'],
            'mango' => ['ম্যাংগো', 'আম'],
            'chanachur' => ['চানাচুর'],
            'chips' => ['চিপস'],
            'noodles' => ['নুডলস'],
            'maggi' => ['ম্যাগি'],
        ];
    }

    /**
     * বাংলিশ থেকে বাংলা ফোনেটিক রূপান্তর
     */
    protected function transliterateBanglishToBengali(string $word): string
    {
        $multi = [
            'kkh' => 'ক্ষ', 'kh' => 'খ', 'gh' => 'ঘ', 'ng' => 'ং',
            'ch' => 'চ', 'chh' => 'ছ', 'jh' => 'ঝ',
            'th' => 'থ', 'dh' => 'ধ', 'ph' => 'ফ', 'bh' => 'ভ',
            'sh' => 'শ', 'rh' => 'ঢ়', 'rr' => 'ড়',
            'oya' => 'য়া', 'oye' => 'য়ে', 'oyi' => 'য়ি', 'oy' => 'য়',
            'ee' => 'ী', 'oo' => 'ূ', 'ou' => 'ৌ', 'oi' => 'ৈ', 'ai' => 'াই',
        ];

        $singleConsonants = [
            'k' => 'ক', 'g' => 'গ', 'c' => 'ক', 'j' => 'জ', 'z' => 'জ',
            't' => 'ত', 'd' => 'দ', 'n' => 'ন', 'p' => 'প', 'f' => 'ফ',
            'b' => 'ব', 'm' => 'ম', 'r' => 'র', 'l' => 'ল', 's' => 'স',
            'h' => 'হ', 'v' => 'ভ', 'w' => 'ও', 'y' => 'য়'
        ];

        $vowelsInitial = [
            'a' => 'আ', 'e' => 'এ', 'i' => 'ই', 'o' => 'ও', 'u' => 'উ'
        ];

        $vowelsKar = [
            'a' => 'া', 'e' => 'ে', 'i' => 'ি', 'o' => 'ো', 'u' => 'ু'
        ];

        $len = strlen($word);
        $res = '';
        $i = 0;
        $prevWasConsonant = false;

        while ($i < $len) {
            if ($i + 3 <= $len) {
                $sub3 = substr($word, $i, 3);
                if (isset($multi[$sub3])) {
                    $res .= $multi[$sub3];
                    $i += 3;
                    $prevWasConsonant = true;
                    continue;
                }
            }
            if ($i + 2 <= $len) {
                $sub2 = substr($word, $i, 2);
                if (isset($multi[$sub2])) {
                    $res .= $multi[$sub2];
                    $i += 2;
                    $prevWasConsonant = true;
                    continue;
                }
            }
            $char = $word[$i];
            if (isset($singleConsonants[$char])) {
                $res .= $singleConsonants[$char];
                $prevWasConsonant = true;
                $i++;
            } elseif (isset($vowelsKar[$char])) {
                if ($prevWasConsonant) {
                    $res .= $vowelsKar[$char];
                } else {
                    $res .= $vowelsInitial[$char] ?? $char;
                }
                $prevWasConsonant = false;
                $i++;
            } else {
                $res .= $char;
                $prevWasConsonant = false;
                $i++;
            }
        }

        return $res;
    }

    public function checkout(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় সম্পন্ন করার অনুমতি আপনার নেই।'], 403);
        }

        // প্যাকেজের মাসিক ইনভয়েস লিমিট চেক
        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->invoice_limit_monthly > 0) {
            $monthInvoices = Sale::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->count();
            if ($monthInvoices >= $activeSub->plan->invoice_limit_monthly) {
                return response()->json([
                    'success' => false,
                    'message' => "আপনার প্যাকেজের চলতি মাসের ইনভয়েস লিমিট ({$activeSub->plan->invoice_limit_monthly}টি) পূর্ণ হয়ে গেছে। আরও বিক্রি করতে প্যাকেজ আপগ্রেড করুন।"
                ], 422);
            }
        }

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'paid_amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_type' => 'required|string',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $fifoStock = app(FifoStockService::class);
                $itemsData = $request->items;
                $subtotal = 0;
                $saleItemsToInsert = [];

                foreach ($itemsData as $item) {
                    $product = Product::lockForUpdate()->find($item['id']);

                    if (!$product) {
                        throw new \RuntimeException('পণ্য পাওয়া যায়নি!');
                    }

                    $qty = (float) $item['quantity'];
                    $allocations = $fifoStock->deductFifo($product, $qty);

                    $price = (float) $product->selling_price;
                    $subtotal += $qty * $price;

                    foreach ($allocations as $alloc) {
                        $saleItemsToInsert[] = [
                            'product_id' => $product->id,
                            'quantity' => $alloc['quantity'],
                            'unit_cost' => $alloc['purchase_price'],
                            'unit_price' => $price,
                            'subtotal' => $alloc['quantity'] * $price,
                        ];
                    }
                }

            $discount = (float) ($request->discount ?? 0);
            $grandTotal = max(0, $subtotal - $discount);
            $paidAmount = (float) $request->paid_amount;
            $dueAmount = max(0, $grandTotal - $paidAmount);

            // গ্রাহক হ্যান্ডলিং
            $customerId = $request->customer_id;
            if (empty($customerId)) {
                // ডিফল্ট ওয়াক-ইন কাস্টমার
                $defaultCustomer = Customer::firstOrCreate(
                    ['business_id' => auth()->user()->business_id, 'name' => 'সাধারণ ক্রেতা (Walk-in)'],
                    ['phone' => 'N/A', 'total_due' => 0]
                );
                $customerId = $defaultCustomer->id;
            }

            // যদি বাকি থাকে তবে কাস্টমার বাকি খাতায় যুক্ত হবে
            if ($dueAmount > 0 && $customerId) {
                $customer = Customer::find($customerId);
                if ($customer) {
                    $customer->increment('total_due', $dueAmount);
                }
            }

            $invoiceNo = 'INV-' . date('ymd') . '-' . rand(1000, 9999);

            $sale = Sale::create([
                'user_id' => auth()->id(),
                'customer_id' => $customerId,
                'invoice_no' => $invoiceNo,
                'date' => now()->format('Y-m-d'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_type' => $request->payment_type,
                'note' => $request->note,
                'status' => 'completed',
            ]);

            foreach ($saleItemsToInsert as $item) {
                $item['sale_id'] = $sale->id;
                SaleItem::create($item);
            }

            return response()->json([
                'success' => true,
                'message' => 'বিক্রি সফলভাবে সম্পন্ন হয়েছে!',
                'sale_id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'receipt_url' => route('sales.receipt', $sale->id),
            ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
