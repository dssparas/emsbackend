<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index($headId)
    {
        $memberExpenses = Expense::with(['head', 'category'])
            ->where('head_user_id', $headId)
            ->whereColumn('head_user_id', '!=', 'member_user_id')
            ->get();

        return view('admin.members_expense', compact('memberExpenses', 'headId'));
    }

    public function create($headId)
    {
        $head = DB::table('expense_user')->where('user_id', $headId)->first();

        $members = DB::table('family_user')
            ->join('expense_user', 'family_user.member_user_id', '=', 'expense_user.user_id')
            ->where('family_user.head_user_id', $headId)
            ->select('expense_user.user_id', 'expense_user.user_name')
            ->get();

        $categories = DB::table('expense_categories')->get();

        return view('admin.member_expenses_create', compact('head', 'members', 'categories', 'headId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'head_user_id' => 'required|exists:expense_user,user_id',
            'member_user_id' => 'required|exists:expense_user,user_id',
            'category_id' => 'required|exists:expense_categories,category_id',
            'amount' => 'required|numeric',
            'description' => 'nullable|string',
            'expense_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
        ]);

        DB::table('expense')->insert([
            'head_user_id' => $request->head_user_id,
            'member_user_id' => $request->member_user_id,
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'description' => $request->description,
            'expense_date' => $request->expense_date,
            'payment_method' => $request->payment_method,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.member_expenses.index', $request->head_user_id)
            ->with('success', 'Member expense added successfully!');
    }

    public function edit($expenseId)
    {
        $expense = DB::table('expense')->where('expense_id', $expenseId)->first();
        $headId = $expense->head_user_id;

        $members = DB::table('family_user')
            ->join('expense_user', 'family_user.member_user_id', '=', 'expense_user.user_id')
            ->where('family_user.head_user_id', $headId)
            ->select('expense_user.user_id', 'expense_user.user_name')
            ->get();

        $categories = DB::table('expense_categories')->get();

        return view('admin.member_expenses_edit', compact('expense', 'members', 'categories', 'headId'));
    }

    public function update(Request $request, $expenseId)
    {
        $request->validate([
            'member_user_id' => 'required|exists:expense_user,user_id',
            'category_id' => 'required|exists:expense_categories,category_id',
            'amount' => 'required|numeric',
            'description' => 'nullable|string',
            'expense_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $expense = DB::table('expense')->where('expense_id', $expenseId)->first();

        DB::table('expense')->where('expense_id', $expenseId)->update([
            'member_user_id' => $request->member_user_id,
            'category_id' => $request->category_id,
            'amount' => $request->amount,
            'description' => $request->description,
            'expense_date' => $request->expense_date,
            'payment_method' => $request->payment_method,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.member_expenses.index', $request->head_user_id)
            ->with('success', 'Member expense updated successfully!');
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
