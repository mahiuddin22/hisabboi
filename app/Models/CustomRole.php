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
                'name' => __('View Products & Stock'),
                'description' => __('Permission to view product list and current stock'),
                'module' => 'products',
                'group' => __('Products & Stock Management'),
                'action' => __('View'),
            ],
            'products.create' => [
                'name' => __('Create New Product'),
                'description' => __('Permission to create and add new products to list'),
                'module' => 'products',
                'group' => __('Products & Stock Management'),
                'action' => __('Create'),
            ],
            'products.edit' => [
                'name' => __('Edit / Update Product'),
                'description' => __('Permission to edit product name, purchase/sale price or stock'),
                'module' => 'products',
                'group' => __('Products & Stock Management'),
                'action' => __('Edit'),
            ],
            'products.delete' => [
                'name' => __('Delete Product'),
                'description' => __('Permission to delete products from the list'),
                'module' => 'products',
                'group' => __('Products & Stock Management'),
                'action' => __('Delete'),
            ],

            // ২. ক্যাটাগরি ও ব্র্যান্ড
            'categories.view' => [
                'name' => __('View Categories & Brands'),
                'description' => __('Permission to view category and brand lists'),
                'module' => 'categories',
                'group' => __('Categories & Brands'),
                'action' => __('View'),
            ],
            'categories.create' => [
                'name' => __('Create Categories & Brands'),
                'description' => __('Permission to create new categories or brands'),
                'module' => 'categories',
                'group' => __('Categories & Brands'),
                'action' => __('Create'),
            ],
            'categories.edit' => [
                'name' => __('Edit Categories & Brands'),
                'description' => __('Permission to edit category or brand names'),
                'module' => 'categories',
                'group' => __('Categories & Brands'),
                'action' => __('Edit'),
            ],
            'categories.delete' => [
                'name' => __('Delete Categories & Brands'),
                'description' => __('Permission to delete categories or brands'),
                'module' => 'categories',
                'group' => __('Categories & Brands'),
                'action' => __('Delete'),
            ],

            // ৩. পিওএস ও বিক্রয়
            'pos.create' => [
                'name' => __('POS Quick Sale / Create Bill'),
                'description' => __('Permission to create quick sale invoices at cash counter'),
                'module' => 'pos',
                'group' => __('POS & Sales Ledger'),
                'action' => __('Create'),
            ],
            'sales.view' => [
                'name' => __('View Sales Invoices & Receipts'),
                'description' => __('Permission to view all completed sales invoices and receipts'),
                'module' => 'sales',
                'group' => __('POS & Sales Ledger'),
                'action' => __('View'),
            ],
            'sales.delete' => [
                'name' => __('Cancel / Delete Sales Invoice'),
                'description' => __('Permission to cancel or delete incorrect sales invoices'),
                'module' => 'sales',
                'group' => __('POS & Sales Ledger'),
                'action' => __('Delete'),
            ],

            // ৪. কাস্টমার ও বাকি খাতা
            'customers.view' => [
                'name' => __('View Customers & Due Book'),
                'description' => __('Permission to view customer list and due ledger'),
                'module' => 'customers',
                'group' => __('Customers & Due Book'),
                'action' => __('View'),
            ],
            'customers.create' => [
                'name' => __('Add New Customer'),
                'description' => __('Permission to add new customer information to system'),
                'module' => 'customers',
                'group' => __('Customers & Due Book'),
                'action' => __('Create'),
            ],
            'customers.edit' => [
                'name' => __('Edit Customer Info'),
                'description' => __('Permission to edit customer name, mobile or address'),
                'module' => 'customers',
                'group' => __('Customers & Due Book'),
                'action' => __('Edit'),
            ],
            'customers.delete' => [
                'name' => __('Delete Customer'),
                'description' => __('Permission to delete customer profile'),
                'module' => 'customers',
                'group' => __('Customers & Due Book'),
                'action' => __('Delete'),
            ],
            'customers.payment' => [
                'name' => __('Collect Due Payment'),
                'description' => __('Permission to record customer due payment receipts'),
                'module' => 'customers',
                'group' => __('Customers & Due Book'),
                'action' => __('Payment'),
            ],

            // ৫. মহাজন ও সাপ্লায়ার (ক্রয় খাতা)
            'suppliers.view' => [
                'name' => __('View Suppliers & Purchases'),
                'description' => __('Permission to view supplier list and wholesale purchase invoices'),
                'module' => 'suppliers',
                'group' => __('Suppliers & Purchase Ledger'),
                'action' => __('View'),
            ],
            'suppliers.create' => [
                'name' => __('Add Supplier & Purchase Invoice'),
                'description' => __('Permission to add new supplier and record purchase invoices'),
                'module' => 'suppliers',
                'group' => __('Suppliers & Purchase Ledger'),
                'action' => __('Create'),
            ],
            'suppliers.edit' => [
                'name' => __('Edit Supplier Info'),
                'description' => __('Permission to edit supplier information'),
                'module' => 'suppliers',
                'group' => __('Suppliers & Purchase Ledger'),
                'action' => __('Edit'),
            ],
            'suppliers.delete' => [
                'name' => __('Delete Supplier'),
                'description' => __('Permission to delete supplier or purchase invoice'),
                'module' => 'suppliers',
                'group' => __('Suppliers & Purchase Ledger'),
                'action' => __('Delete'),
            ],
            'suppliers.payment' => [
                'name' => __('Pay Supplier Due'),
                'description' => __('Permission to record supplier due payment entries'),
                'module' => 'suppliers',
                'group' => __('Suppliers & Purchase Ledger'),
                'action' => __('Payment'),
            ],

            // ৬. দৈনন্দিন খরচ (Expenses)
            'expenses.view' => [
                'name' => __('View Expense List'),
                'description' => __('Permission to view miscellaneous daily shop expenses'),
                'module' => 'expenses',
                'group' => __('Daily Expense Entry'),
                'action' => __('View'),
            ],
            'expenses.create' => [
                'name' => __('Add New Expense'),
                'description' => __('Permission to record new shop expense entries'),
                'module' => 'expenses',
                'group' => __('Daily Expense Entry'),
                'action' => __('Create'),
            ],
            'expenses.edit' => [
                'name' => __('Edit / Update Expense'),
                'description' => __('Permission to edit previously recorded expense entries'),
                'module' => 'expenses',
                'group' => __('Daily Expense Entry'),
                'action' => __('Edit'),
            ],
            'expenses.delete' => [
                'name' => __('Delete Expense'),
                'description' => __('Permission to delete expense entries'),
                'module' => 'expenses',
                'group' => __('Daily Expense Entry'),
                'action' => __('Delete'),
            ],

            // ৭. রিপোর্ট ও বিশ্লেষণ
            'reports.view' => [
                'name' => __('View Profit-Loss & Sales Reports'),
                'description' => __('Permission to view overall business profit-loss, sales and stock reports'),
                'module' => 'reports',
                'group' => __('Accounts & Profit-Loss Reports'),
                'action' => __('View'),
            ],
            'reports.export' => [
                'name' => __('Export Report Excel / PDF'),
                'description' => __('Permission to download and print report files'),
                'module' => 'reports',
                'group' => __('Accounts & Profit-Loss Reports'),
                'action' => __('Export'),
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
