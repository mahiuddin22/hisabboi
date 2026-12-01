<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'দৈনন্দিন খরচের তালিকা দেখার অনুমতি আপনার নেই।'], 403);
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

        $filteredTotal = (float) (clone $query)->sum('amount');
        $expenses = $query->latest('date')->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $expenses,
            'today_expense' => (float) Expense::where('date', now()->format('Y-m-d'))->sum('amount'),
            'month_expense' => (float) Expense::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->sum('amount'),
            'filtered_total' => $filteredTotal,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.create')) {
            return response()->json(['success' => false, 'message' => 'খরচ এন্ট্রি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'date' => 'nullable|date',
        ]);

        $expense = Expense::create([
            'expense_category_id' => $request->expense_category_id,
            'user_id' => auth()->id(),
            'title' => $request->title,
            'amount' => $request->amount,
            'date' => $request->date ?? now()->format('Y-m-d'),
            'payment_method' => $request->payment_method ?? 'cash',
            'note' => $request->note,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'খরচ এন্ট্রি সফল হয়েছে।',
            'data' => $expense->load('category'),
        ], 201);
    }

    public function show(Request $request, Expense $expense)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'খরচ দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $expense->load(['category', 'user']),
        ]);
    }

    public function destroy(Request $request, Expense $expense)
    {
        if (!$request->user()->hasPermission('expenses.delete')) {
            return response()->json(['success' => false, 'message' => 'খরচ মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'খরচটি মুছে ফেলা হয়েছে।',
        ]);
    }

    public function categories(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.view')) {
            return response()->json(['success' => false, 'message' => 'খরচের খাত দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => ExpenseCategory::all(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        if (!$request->user()->hasPermission('expenses.create')) {
            return response()->json(['success' => false, 'message' => 'খরচের নতুন খাত তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate(['name' => 'required|string|max:255']);
        $category = ExpenseCategory::create(['name' => $request->name]);

        return response()->json([
            'success' => true,
            'message' => 'খরচের নতুন খাত তৈরি করা হয়েছে।',
            'data' => $category,
        ], 201);
    }
}
