<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('customers.view')) {
            abort(403, 'কাস্টমার তালিকা দেখার অনুমতি আপনার নেই।');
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
        } elseif ($request->filled('due_only')) {
            $query->where('total_due', '>', 0);
        }

        if ($request->filled('min_due')) {
            $query->where('total_due', '>=', (float) $request->min_due);
        }

        if ($request->filled('max_due')) {
            $query->where('total_due', '<=', (float) $request->max_due);
        }

        // সর্টিং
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

        $customers = $query->paginate(15)->withQueryString();
        $totalCustomerDue = Customer::sum('total_due');
        $totalCustomers = Customer::count();

        return view('customers.index', compact('customers', 'totalCustomerDue', 'totalCustomers'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('customers.create')) {
            abort(403, 'নতুন গ্রাহক যোগ করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'opening_due' => 'nullable|numeric|min:0',
        ]);

        Customer::create([
            'name' => $request->name,
            'phone' => $request->phone ?? 'N/A',
            'email' => $request->email,
            'address' => $request->address,
            'total_due' => $request->opening_due ?? 0,
        ]);

        return back()->with('success', 'নতুন গ্রাহক সফলভাবে যুক্ত করা হয়েছে।');
    }

    public function show(Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.view')) {
            abort(403, 'কাস্টমারের তথ্য দেখার অনুমতি আপনার নেই।');
        }

        $customer->load(['sales' => function ($q) {
            $q->latest()->take(20);
        }, 'payments' => function ($q) {
            $q->latest()->take(20);
        }]);

        return view('customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.edit')) {
            abort(403, 'গ্রাহকের তথ্য এডিট করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $customer->update([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
        ]);

        return back()->with('success', 'কাস্টমার তথ্য আপডেট করা হয়েছে।');
    }

    public function payDue(Request $request, Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.payment')) {
            abort(403, 'বকেয়া টাকা আদায়ের অনুমতি আপনার নেই।');
        }

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
        ], [
            'amount.required' => 'পরিশোধের টাকার পরিমাণ দিন।',
            'payment_date.required' => 'তারিখ দিন।',
        ]);

        $amount = (float) $request->amount;

        if ($amount > $customer->total_due) {
            return back()->with('error', 'পরিশোধের পরিমাণ বর্তমান মোট বাকির (৳ ' . number_format($customer->total_due, 2) . ') চেয়ে বেশি হতে পারে না।');
        }

        DB::transaction(function () use ($request, $customer, $amount) {
            // ১. কাস্টমার পেমেন্ট রেকর্ড তৈরি
            CustomerPayment::create([
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'note' => $request->note ?? 'বাকি আদায়',
            ]);

            // ২. মোট বাকি কমানো
            $customer->decrement('total_due', $amount);
        });

        return back()->with('success', "৳ " . number_format($amount, 2) . " টাকা বাকি আদায় সফল হয়েছে। বর্তমান বাকি: ৳ " . number_format($customer->total_due, 2));
    }

    public function destroy(Customer $customer)
    {
        if (!auth()->user()->hasPermission('customers.delete')) {
            abort(403, 'গ্রাহক মুছে ফেলার অনুমতি আপনার নেই।');
        }

        if ($customer->sales()->count() > 0) {
            return back()->with('error', 'এই গ্রাহকের বিক্রয় চালান থাকায় মুছে ফেলা যাবে না।');
        }

        $customer->delete();
        return back()->with('success', 'গ্রাহকের তথ্য সফলভাবে মুছে ফেলা হয়েছে।');
    }
}