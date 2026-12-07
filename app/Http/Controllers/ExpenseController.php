<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService)
    {
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('expenses.view')) {
            abort(403, 'দৈনন্দিন খরচের তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->expenseService->list(
            $request->only('search', 'date', 'from_date', 'to_date', 'category_id', 'payment_method', 'min_amount', 'max_amount'),
            15,
            true
        );

        $expenses = $result['expenses'];
        $categories = $this->expenseService->categories();
        $todayExpense = $result['today_expense'];
        $monthExpense = $result['month_expense'];
        $filteredTotal = $result['filtered_total'];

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

        $this->expenseService->create(
            $request->only('expense_category_id', 'title', 'amount', 'date', 'payment_method', 'note'),
            auth()->id()
        );

        return back()->with('success', 'খরচ সফলভাবে এন্ট্রি করা হয়েছে।');
    }

    public function storeCategory(Request $request)
    {
        if (!auth()->user()->hasPermission('expenses.create')) {
            abort(403, 'খরচের নতুন খাত তৈরি করার অনুমতি আপনার নেই।');
        }

        $validated = $request->validate(['name' => 'required|string|max:255']);
        $this->expenseService->createCategory($validated['name']);
        return back()->with('success', 'খরচের নতুন খাত তৈরি করা হয়েছে।');
    }

    public function destroy(Expense $expense)
    {
        if (!auth()->user()->hasPermission('expenses.delete')) {
            abort(403, 'খরচ মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $this->expenseService->delete($expense);
        return back()->with('success', 'খরচটি মুছে ফেলা হয়েছে।');
    }
}
