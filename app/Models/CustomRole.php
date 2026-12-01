<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_system',
        'is_active',
    ];

    protected $casts = [
        'permissions' => 'array',
        'is_system'   => 'boolean',
        'is_active'   => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $perms = $this->permissions ?? [];

        // ফুল এক্সেস
        if (in_array('*', $perms)) {
            return true;
        }

        // হুবহু মিল
        if (in_array($permission, $perms)) {
            return true;
        }

        // যদি মডিউল ভিত্তিক চেক হয় (যেমন 'products')
        if (!str_contains($permission, '.')) {
            if ($permission === 'categories_brands') {
                return $this->hasPermission('categories');
            }

            foreach ($perms as $p) {
                if (str_starts_with($p, $permission . '.') || $p === $permission) {
                    return true;
                }
            }
        } else {
            // যদি অ্যাকশন ভিত্তিক চেক হয় (যেমন 'products.create')
            $parts = explode('.', $permission);
            $module = $parts[0];

            // যদি রোলে পুরো মডিউলের অনুমোদন থাকে
            if (in_array($module, $perms)) {
                return true;
            }

            // লেগ্যাসি মডিউল চেক (categories_brands)
            if ($module === 'categories' && in_array('categories_brands', $perms)) {
                return true;
            }
        }

        return false;
    }

    /**
     * সিস্টেমে উপলব্ধ সকল সুনির্দিষ্ট (CRUD) পারমিশনের তালিকা
     */
    public static function getAvailablePermissions(): array
    {
        return [
            // ১. পণ্য ও ইনভেন্টরি
            'products.view' => [
                'name' => 'পণ্য ও স্টক দেখা',
                'description' => 'পণ্যের তালিকা ও বর্তমান স্টক দেখার অনুমতি',
                'module' => 'products',
                'group' => 'পণ্য ও স্টক ব্যবস্থাপনা',
                'action' => 'দেখা (View)',
            ],
            'products.create' => [
                'name' => 'নতুন পণ্য তৈরি',
                'description' => 'নতুন পণ্য তৈরি ও তালিকায় যুক্ত করার অনুমতি',
                'module' => 'products',
                'group' => 'পণ্য ও স্টক ব্যবস্থাপনা',
                'action' => 'তৈরি (Create)',
            ],
            'products.edit' => [
                'name' => 'পণ্য এডিট / সংশোধন',
                'description' => 'পণ্যের নাম, ক্রয়/বিক্রয় মূল্য বা স্টক সংশোধন করার অনুমতি',
                'module' => 'products',
                'group' => 'পণ্য ও স্টক ব্যবস্থাপনা',
                'action' => 'এডিট (Edit)',
            ],
            'products.delete' => [
                'name' => 'পণ্য ডিলিট / মুছে ফেলা',
                'description' => 'পণ্য তালিকা থেকে মুছে ফেলার অনুমতি',
                'module' => 'products',
                'group' => 'পণ্য ও স্টক ব্যবস্থাপনা',
                'action' => 'ডিলিট (Delete)',
            ],

            // ২. ক্যাটাগরি ও ব্র্যান্ড
            'categories.view' => [
                'name' => 'ক্যাটাগরি ও ব্র্যান্ড দেখা',
                'description' => 'ক্যাটাগরি ও ব্র্যান্ড তালিকা দেখার অনুমতি',
                'module' => 'categories',
                'group' => 'ক্যাটাগরি ও ব্র্যান্ড',
                'action' => 'দেখা (View)',
            ],
            'categories.create' => [
                'name' => 'ক্যাটাগরি ও ব্র্যান্ড তৈরি',
                'description' => 'নতুন ক্যাটাগরি বা ব্র্যান্ড তৈরি করার অনুমতি',
                'module' => 'categories',
                'group' => 'ক্যাটাগরি ও ব্র্যান্ড',
                'action' => 'তৈরি (Create)',
            ],
            'categories.edit' => [
                'name' => 'ক্যাটাগরি ও ব্র্যান্ড এডিট',
                'description' => 'ক্যাটাগরি বা ব্র্যান্ডের নাম সংশোধন করার অনুমতি',
                'module' => 'categories',
                'group' => 'ক্যাটাগরি ও ব্র্যান্ড',
                'action' => 'এডিট (Edit)',
            ],
            'categories.delete' => [
                'name' => 'ক্যাটাগরি ও ব্র্যান্ড ডিলিট',
                'description' => 'ক্যাটাগরি বা ব্র্যান্ড মুছে ফেলার অনুমতি',
                'module' => 'categories',
                'group' => 'ক্যাটাগরি ও ব্র্যান্ড',
                'action' => 'ডিলিট (Delete)',
            ],

            // ৩. পিওএস ও বিক্রয়
            'pos.create' => [
                'name' => 'পিওএস দ্রুত বিক্রয় / বিল তৈরি',
                'description' => 'ক্যাশ কাউন্টারে দ্রুত বিক্রয় ইনভয়েস তৈরি করার অনুমতি',
                'module' => 'pos',
                'group' => 'পিওএস ও বিক্রয় খাতা',
                'action' => 'তৈরি (Create)',
            ],
            'sales.view' => [
                'name' => 'বিক্রয় চালান ও রসিদ দেখা',
                'description' => 'পূর্বে সম্পন্ন হওয়া সকল বিক্রয় চালান ও রসিদ দেখার অনুমতি',
                'module' => 'sales',
                'group' => 'পিওএস ও বিক্রয় খাতা',
                'action' => 'দেখা (View)',
            ],
            'sales.delete' => [
                'name' => 'বিক্রয় চালান বাতিল / ডিলিট',
                'description' => 'ভুল বিক্রয় চালান বাতিল বা মুছে ফেলার অনুমতি',
                'module' => 'sales',
                'group' => 'পিওএস ও বিক্রয় খাতা',
                'action' => 'ডিলিট (Delete)',
            ],

            // ৪. কাস্টমার ও বাকি খাতা
            'customers.view' => [
                'name' => 'কাস্টমার ও বাকি খাতা দেখা',
                'description' => 'গ্রাহক তালিকা ও বাকি খাতা দেখার অনুমতি',
                'module' => 'customers',
                'group' => 'কাস্টমার ও বাকি খাতা',
                'action' => 'দেখা (View)',
            ],
            'customers.create' => [
                'name' => 'নতুন কাস্টমার যোগ করা',
                'description' => 'নতুন গ্রাহকের তথ্য সিস্টেমে এন্ট্রি করার অনুমতি',
                'module' => 'customers',
                'group' => 'কাস্টমার ও বাকি খাতা',
                'action' => 'তৈরি (Create)',
            ],
            'customers.edit' => [
                'name' => 'কাস্টমার তথ্য এডিট',
                'description' => 'গ্রাহকের নাম, মোবাইল বা ঠিকানা সংশোধন করার অনুমতি',
                'module' => 'customers',
                'group' => 'কাস্টমার ও বাকি খাতা',
                'action' => 'এডিট (Edit)',
            ],
            'customers.delete' => [
                'name' => 'কাস্টমার ডিলিট / মুছে ফেলা',
                'description' => 'গ্রাহকের প্রোফাইল মুছে ফেলার অনুমতি',
                'module' => 'customers',
                'group' => 'কাস্টমার ও বাকি খাতা',
                'action' => 'ডিলিট (Delete)',
            ],
            'customers.payment' => [
                'name' => 'বকেয়া টাকা জমা নেওয়া',
                'description' => 'কাস্টমারের বকেয়া টাকা আদায়ের রসিদ এন্ট্রি করার অনুমতি',
                'module' => 'customers',
                'group' => 'কাস্টমার ও বাকি খাতা',
                'action' => 'পেমেন্ট (Payment)',
            ],

            // ৫. মহাজন ও সাপ্লায়ার (ক্রয় খাতা)
            'suppliers.view' => [
                'name' => 'মহাজন ও ক্রয় চালান দেখা',
                'description' => 'মহাজনের তালিকা ও পাইকারি ক্রয় চালান দেখার অনুমতি',
                'module' => 'suppliers',
                'group' => 'মহাজন ও ক্রয় চালান',
                'action' => 'দেখা (View)',
            ],
            'suppliers.create' => [
                'name' => 'নতুন মহাজন ও ক্রয় চালান তৈরি',
                'description' => 'নতুন মহাজন যোগ ও ক্রয় চালান এন্ট্রি করার অনুমতি',
                'module' => 'suppliers',
                'group' => 'মহাজন ও ক্রয় চালান',
                'action' => 'তৈরি (Create)',
            ],
            'suppliers.edit' => [
                'name' => 'মহাজন তথ্য এডিট',
                'description' => 'মহাজনের তথ্য সংশোধন করার অনুমতি',
                'module' => 'suppliers',
                'group' => 'মহাজন ও ক্রয় চালান',
                'action' => 'এডিট (Edit)',
            ],
            'suppliers.delete' => [
                'name' => 'মহাজন ডিলিট / মুছে ফেলা',
                'description' => 'মহাজন বা ক্রয় চালান মুছে ফেলার অনুমতি',
                'module' => 'suppliers',
                'group' => 'মহাজন ও ক্রয় চালান',
                'action' => 'ডিলিট (Delete)',
            ],
            'suppliers.payment' => [
                'name' => 'মহাজনের বাকি পরিশোধ',
                'description' => 'মহাজনের বকেয়া পাওনা পরিশোধের এন্ট্রি করার অনুমতি',
                'module' => 'suppliers',
                'group' => 'মহাজন ও ক্রয় চালান',
                'action' => 'পেমেন্ট (Payment)',
            ],

            // ৬. দৈনন্দিন খরচ (Expenses)
            'expenses.view' => [
                'name' => 'খরচের তালিকা দেখা',
                'description' => 'দোকানের বিবিধ দৈনন্দিন খরচের তালিকা দেখার অনুমতি',
                'module' => 'expenses',
                'group' => 'দৈনন্দিন খরচ এন্ট্রি',
                'action' => 'দেখা (View)',
            ],
            'expenses.create' => [
                'name' => 'নতুন খরচ এন্ট্রি',
                'description' => 'দোকানের নতুন খরচের হিসাব এন্ট্রি করার অনুমতি',
                'module' => 'expenses',
                'group' => 'দৈনন্দিন খরচ এন্ট্রি',
                'action' => 'তৈরি (Create)',
            ],
            'expenses.edit' => [
                'name' => 'খরচ এডিট / সংশোধন',
                'description' => 'পূর্বে এন্ট্রি করা খরচের হিসাব সংশোধন করার অনুমতি',
                'module' => 'expenses',
                'group' => 'দৈনন্দিন খরচ এন্ট্রি',
                'action' => 'এডিট (Edit)',
            ],
            'expenses.delete' => [
                'name' => 'খরচ ডিলিট / মুছে ফেলা',
                'description' => 'খরচের হিসাব মুছে ফেলার অনুমতি',
                'module' => 'expenses',
                'group' => 'দৈনন্দিন খরচ এন্ট্রি',
                'action' => 'ডিলিট (Delete)',
            ],

            // ৭. রিপোর্ট ও বিশ্লেষণ
            'reports.view' => [
                'name' => 'লাভ-ক্ষতি ও বিক্রয় রিপোর্ট দেখা',
                'description' => 'ব্যবসায়িক লাভ-ক্ষতি, বিক্রয় ও স্টকের সার্বিক রিপোর্ট দেখার অনুমতি',
                'module' => 'reports',
                'group' => 'হিসাব ও লাভ-ক্ষতি রিপোর্ট',
                'action' => 'দেখা (View)',
            ],
            'reports.export' => [
                'name' => 'রিপোর্ট এক্সেল / পিডিএফ ডাউনলোড',
                'description' => 'রিপোর্ট ফাইল ডাউনলোড ও প্রিন্ট করার অনুমতি',
                'module' => 'reports',
                'group' => 'হিসাব ও লাভ-ক্ষতি রিপোর্ট',
                'action' => 'ডাউনলোড (Export)',
            ],
        ];
    }

    /**
     * গ্রুপ অনুযায়ী পারমিশন সাজানো
     */
    public static function getPermissionsGrouped(): array
    {
        $permissions = static::getAvailablePermissions();
        $grouped = [];

        foreach ($permissions as $key => $perm) {
            $group = $perm['group'];
            if (!isset($grouped[$group])) {
                $grouped[$group] = [];
            }
            $grouped[$group][$key] = $perm;
        }

        return $grouped;
    }
}
