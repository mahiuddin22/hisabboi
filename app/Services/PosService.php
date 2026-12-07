<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PosService
{
    public function __construct(private readonly FifoStockService $fifoStock)
    {
    }

    public function getInitialData(): array
    {
        return [
            'categories' => Category::all(),
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->latest()
                ->take(30)
                ->get(),
        ];
    }

    public function searchProducts(string $term = '', mixed $categoryId = null): Collection
    {
        $term = trim($term);
        $query = Product::where('is_active', true);

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if ($term === '') {
            return $query->take(30)->get();
        }

        $exactBarcode = (clone $query)->where('barcode', $term)->first();
        if ($exactBarcode) {
            return new Collection([$exactBarcode]);
        }

        $words = preg_split('/[\s,\-_]+/', $term);
        $words = array_values(array_filter($words, fn ($w) => strlen(trim($w)) > 0));

        if (empty($words)) {
            return $query->take(30)->get();
        }

        $allTokenVariants = [];
        foreach ($words as $word) {
            $allTokenVariants[] = $this->generateSearchVariants($word);
        }

        $strictQuery = clone $query;
        $strictQuery->where(function ($q) use ($allTokenVariants) {
            foreach ($allTokenVariants as $variants) {
                $q->where(function ($subQ) use ($variants) {
                    foreach ($variants as $v) {
                        $subQ->orWhere('name', 'like', "%{$v}%")
                            ->orWhere('code', 'like', "%{$v}%");

                        if (strlen($v) >= 4) {
                            $subQ->orWhere('barcode', 'like', "%{$v}%");
                        }
                    }
                });
            }
        });

        $products = $strictQuery->take(30)->get();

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

        return $products;
    }

    public function getInvoiceLimitError(User $user): ?string
    {
        $business = $user->business;
        $activeSub = $business ? $business->activeSubscription : null;

        if ($activeSub && $activeSub->plan && $activeSub->plan->invoice_limit_monthly > 0) {
            $monthInvoices = Sale::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->count();
            if ($monthInvoices >= $activeSub->plan->invoice_limit_monthly) {
                return "আপনার প্যাকেজের চলতি মাসের ইনভয়েস লিমিট ({$activeSub->plan->invoice_limit_monthly}টি) পূর্ণ হয়ে গেছে। আরও বিক্রি করতে প্যাকেজ আপগ্রেড করুন।";
            }
        }

        return null;
    }

    public function checkout(User $user, array $data): Sale
    {
        return DB::transaction(function () use ($user, $data) {
            $subtotal = 0;
            $saleItemsToInsert = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->find($item['id']);

                if (!$product) {
                    throw new \RuntimeException('পণ্য পাওয়া যায়নি!');
                }

                $qty = (float) $item['quantity'];
                $allocations = $this->fifoStock->deductFifo($product, $qty);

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

            $discount = (float) ($data['discount'] ?? 0);
            $grandTotal = max(0, $subtotal - $discount);
            $paidAmount = (float) $data['paid_amount'];
            $dueAmount = max(0, $grandTotal - $paidAmount);

            $customerId = $data['customer_id'] ?? null;
            if (empty($customerId)) {
                $defaultCustomer = Customer::firstOrCreate(
                    ['business_id' => $user->business_id, 'name' => 'সাধারণ ক্রেতা (Walk-in)'],
                    ['phone' => 'N/A', 'total_due' => 0]
                );
                $customerId = $defaultCustomer->id;
            }

            if ($dueAmount > 0 && $customerId) {
                Customer::find($customerId)?->increment('total_due', $dueAmount);
            }

            $sale = Sale::create([
                'user_id' => $user->id,
                'customer_id' => $customerId,
                'invoice_no' => 'INV-' . date('ymd') . '-' . rand(1000, 9999),
                'date' => now()->format('Y-m-d'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_type' => $data['payment_type'],
                'note' => $data['note'] ?? null,
                'status' => 'completed',
            ]);

            foreach ($saleItemsToInsert as $item) {
                $item['sale_id'] = $sale->id;
                SaleItem::create($item);
            }

            return $sale;
        });
    }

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

        $enToBnNums = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];
        $bnToEnNums = array_flip($enToBnNums);

        $bnNum = strtr($word, $enToBnNums);
        if ($bnNum !== $word) {
            $variants[] = $bnNum;
        }
        $enNum = strtr($word, $bnToEnNums);
        if ($enNum !== $word) {
            $variants[] = $enNum;
        }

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

        if (str_contains($word, 'য়')) {
            $variants[] = str_replace('য়', 'য়', $word);
        }
        if (str_contains($word, 'য়')) {
            $variants[] = str_replace('য়', 'য়', $word);
        }
        if (str_contains($word, 'ড়')) {
            $variants[] = str_replace('ড়', 'ড়', $word);
        }
        if (str_contains($word, 'ড়')) {
            $variants[] = str_replace('ড়', 'ড়', $word);
        }
        if (str_contains($word, 'ঢ়')) {
            $variants[] = str_replace('ঢ়', 'ঢ়', $word);
        }
        if (str_contains($word, 'ঢ়')) {
            $variants[] = str_replace('ঢ়', 'ঢ়', $word);
        }

        $dictionary = $this->getBanglishDictionary();
        if (isset($dictionary[$lower])) {
            $variants = array_merge($variants, $dictionary[$lower]);
        }

        if (preg_match('/^[a-z]+$/i', $word)) {
            $phonetic = $this->transliterateBanglishToBengali($lower);
            if (!empty($phonetic)) {
                $variants[] = $phonetic;
                if (str_contains($phonetic, 'ত')) {
                    $variants[] = str_replace('ত', 'ট', $phonetic);
                }
                if (str_contains($phonetic, 'ট')) {
                    $variants[] = str_replace('ট', 'ত', $phonetic);
                }
                if (str_contains($phonetic, 'দ')) {
                    $variants[] = str_replace('দ', 'ড', $phonetic);
                }
                if (str_contains($phonetic, 'ড')) {
                    $variants[] = str_replace('ড', 'দ', $phonetic);
                }
                if (str_contains($phonetic, 'স')) {
                    $variants[] = str_replace('স', 'শ', $phonetic);
                }
                if (str_contains($phonetic, 'শ')) {
                    $variants[] = str_replace('শ', 'স', $phonetic);
                }
                if (str_contains($phonetic, 'ন')) {
                    $variants[] = str_replace('ন', 'ণ', $phonetic);
                }
            }
        }

        return array_values(array_unique(array_filter($variants, fn ($v) => strlen(trim($v)) > 0)));
    }

    protected function getBanglishDictionary(): array
    {
        return [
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
            'h' => 'হ', 'v' => 'ভ', 'w' => 'ও', 'y' => 'য়',
        ];

        $vowelsInitial = [
            'a' => 'আ', 'e' => 'এ', 'i' => 'ই', 'o' => 'ও', 'u' => 'উ',
        ];

        $vowelsKar = [
            'a' => 'া', 'e' => 'ে', 'i' => 'ি', 'o' => 'ো', 'u' => 'ু',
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
}
