<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('customers.view')) {
            return response()->json(['success' => false, 'message' => 'কাস্টমার তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $query = Customer::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('due_status')) {
            if ($request->due_status === 'with_due') {
                $query->where('total_due', '>', 0);
            } elseif ($request->due_status === 'no_due') {
                $query->where('total_due', '<=', 0);
            }
        } elseif ($request->boolean('due_only', false)) {
            $query->where('total_due', '>', 0);
        }

        if ($request->filled('min_due')) {
            $query->where('total_due', '>=', (float) $request->min_due);
        }

        if ($request->filled('max_due')) {
            $query->where('total_due', '<=', (float) $request->max_due);
        }

        $sort = $request->get('sort', 'due_desc');
        if ($sort === 'due_asc') {
            $query->orderBy('total_due', 'asc');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name', 'asc');
        } elseif ($sort === 'latest') {
            $query->latest();
        } else {
            $query->orderBy('total_due', 'desc');
        }

        $customers = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $customers,
            'total_due' => (float) Customer::sum('total_due'),
            'total_customers' => Customer::count(),
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('customers.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন গ্রাহক যোগ করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'opening_due' => 'nullable|numeric|min:0',
        ]);

        $customer = Customer::create([
            'name' => $request->name,
            'phone' => $request->phone ?? 'N/A',
            'email' => $request->email,
            'address' => $request->address,
            'total_due' => $request->opening_due ?? 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নতুন গ্রাহক সফলভাবে যুক্ত করা হয়েছে।',
            'data' => $customer,
        ], 201);
    }

    public function show(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.view')) {
            return response()->json(['success' => false, 'message' => 'কাস্টমারের তথ্য দেখার অনুমতি আপনার নেই।'], 403);
        }

        $customer->load([
            'sales' => fn ($q) => $q->latest()->take(20),
            'payments' => fn ($q) => $q->latest()->take(20),
        ]);

        return response()->json([
            'success' => true,
            'data' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.edit')) {
            return response()->json(['success' => false, 'message' => 'গ্রাহকের তথ্য এডিট করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        $customer->update([
            'name' => $request->name,
            'phone' => $request->phone ?? $customer->phone,
            'email' => $request->email,
            'address' => $request->address,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'কাস্টমার তথ্য আপডেট করা হয়েছে।',
            'data' => $customer->fresh(),
        ]);
    }

    public function payDue(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.payment')) {
            return response()->json(['success' => false, 'message' => 'বকেয়া টাকা আদায়ের অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'payment_date' => 'nullable|date',
        ]);

        $amount = (float) $request->amount;

        if ($amount > $customer->total_due) {
            return response()->json([
                'success' => false,
                'message' => 'পরিশোধের পরিমাণ বর্তমান মোট বাকির চেয়ে বেশি হতে পারে না।',
            ], 422);
        }

        $payment = DB::transaction(function () use ($request, $customer, $amount) {
            $payment = CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'payment_date' => $request->payment_date ?? now()->format('Y-m-d'),
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'note' => $request->note ?? 'API থেকে বাকি আদায়',
            ]);

            $customer->decrement('total_due', $amount);

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'বাকি আদায় সফল হয়েছে।',
            'new_due_balance' => (float) $customer->fresh()->total_due,
            'payment' => $payment,
        ]);
    }

    public function destroy(Request $request, Customer $customer)
    {
        if (!$request->user()->hasPermission('customers.delete')) {
            return response()->json(['success' => false, 'message' => 'গ্রাহক মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        if ($customer->sales()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'এই গ্রাহকের বিক্রয় চালান থাকায় মুছে ফেলা যাবে না।',
            ], 422);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'গ্রাহকের তথ্য সফলভাবে মুছে ফেলা হয়েছে।',
        ]);
    }
}
