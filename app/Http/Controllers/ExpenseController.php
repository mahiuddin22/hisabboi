<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('expenses.view')) {
            abort(403, 'দৈনন্দিন খরচের তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $query = Expense::with(['category', 'user']);

        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->category_id);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', (float) $request->min_amount);
        }

        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', (float) $request->max_amount);
        }

        $expenses = $query->latest('date')->paginate(15)->withQueryString();
        $categories = ExpenseCategory::all();

        $todayExpense = Expense::where('date', now()->format('Y-m-d'))->sum('amount');
        $monthExpense = Expense::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->sum('amount');
        $filteredTotal = (clone $query)->sum('amount');

        return view('expenses.index', compact('expenses', 'categories', 'todayExpense', 'monthExpense', 'filteredTotal'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('expenses.create')) {
            abort(403, 'খরচ এন্ট্রি করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
        ], [
            'title.required' => 'খরচের বিবরণ দিন।',
            'amount.required' => 'টাকার পরিমাণ দিন।',
            'date.required' => 'তারিখ দিন।',
        ]);

        Expense::create([
            'expense_category_id' => $request->expense_category_id,
            'user_id' => auth()->id(),
            'title' => $request->title,
            'amount' => $request->amount,
            'date' => $request->date,
            'payment_method' => $request->payment_method ?? 'cash',
            'note' => $request->note,
        ]);

        return back()->with('success', 'খরচ সফলভাবে এন্ট্রি করা হয়েছে।');
    }

    public function storeCategory(Request $request)
    {
        if (!auth()->user()->hasPermission('expenses.create')) {
            abort(403, 'খরচের নতুন খাত তৈরি করার অনুমতি আপনার নেই।');
        }

        $request->validate(['name' => 'required|string|max:255']);
        ExpenseCategory::create(['name' => $request->name]);
        return back()->with('success', 'খরচের নতুন খাত তৈরি করা হয়েছে।');
    }

    public function destroy(Expense $expense)
    {
        if (!auth()->user()->hasPermission('expenses.delete')) {
            abort(403, 'খরচ মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $expense->delete();
        return back()->with('success', 'খরচটি মুছে ফেলা হয়েছে।');
    }
}
