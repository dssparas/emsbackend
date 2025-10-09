<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HeadExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index($headId)
    {
        $headExpenses = Expense::with(['head', 'category'])
            ->whereColumn('head_user_id', 'member_user_id')
            ->where('head_user_id', $headId)
            ->get();

        return view('admin.head_expenses', compact('headExpenses', 'headId'));
    }

    public function create($headId)
    {
        $categories = ExpenseCategory::all();

        return view('admin.head_expenses_create', compact('headId', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'head_user_id' => 'required|exists:expense_user,user_id',
            'category_id' => 'required|exists:expense_categories,category_id',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:255',
            'expense_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
        ]);

        Expense::create([
            'head_user_id' => $validated['head_user_id'],
            'member_user_id' => $validated['head_user_id'], // self expense
            'category_id' => $validated['category_id'],
            'amount' => $validated['amount'],
            'description' => $validated['description'] ?? null,
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'] ?? null,
        ]);

        return redirect()->route('admin.head_expenses.index', $validated['head_user_id'])
            ->with('success', 'Head expense added successfully!');
    }

    public function edit($expenseId)
    {
        $expense = DB::table('expense')->where('expense_id', $expenseId)->first();

        if (! $expense) {
            return redirect()->back()->with('error', 'Expense not found!');
        }

        $head = DB::table('expense_user')->where('user_id', $expense->head_user_id)->first();
        $categories = DB::table('expense_categories')->get();

        return view('admin.head_expenses_edit', compact('expense', 'categories', 'head'));
    }

    public function update(Request $request, $expenseId)
    {
        $request->validate([
            'category_id' => 'required|exists:expense_categories,category_id',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:255',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $expense = DB::table('expense')->where('expense_id', $expenseId)->first();
        if (! $expense) {
            return redirect()->back()->with('error', 'Expense not found!');
        }

        DB::table('expense')->where('expense_id', $expenseId)->update([
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'description' => $request->description,
            'expense_date' => $request->expense_date,
            'payment_method' => $request->payment_method,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.head_expenses.index', $expense->head_user_id)
            ->with('success', 'Head expense updated successfully!');
    }

    public function destroy($expense_id)
    {
        $headExpenses = Expense::find($expense_id);
        $headExpenses->delete();

        $notification = trans('admin_validation.Delete Successfully');
        $notification = ['messege' => $notification, 'alert-type' => 'success'];

        return redirect()->back()->with($notification);
    }
}