<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseCategoryController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth:admin');
    }
    public function index()
    {
        $categories = ExpenseCategory::all();

        return view('admin.expense_categories', compact('categories'));
    }

    public function create()
    {
        return view('admin.create_expense_categories');
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_name' => 'required|string|max:255',
            'status' => 'required|in:1,0',
        ]);

        ExpenseCategory::create([
            'category_name' => $request->category_name,
            'is_active' => $request->status,
        ]);

        return redirect()
            ->route('admin.expense-categories.index')
            ->with('success', 'Expense category created successfully!');
    }

    public function edit($category_id)
    {
        $category = ExpenseCategory::findOrFail($category_id);
        return view('admin.edit_expense_categories', compact('category'));
    }

    public function destroy($category_id)
    {
        $category = ExpenseCategory::find($category_id);
        $category->delete();

        $notification = trans('admin_validation.Delete Successfully');
        $notification = array('messege'=>$notification,'alert-type'=>'success');
        return redirect()->back()->with($notification);
    }

    public function update(Request $request, $category_id)
    {
        $request->validate([
            'category_name' => 'required|string|max:255',
            'status' => 'required|in:0,1',
        ]);

        $category = ExpenseCategory::findOrFail($category_id);
        $category->update([
            'category_name' => $request->category_name,
            'is_active' => $request->status,
        ]);

        $notification = trans('admin_validation.Update Successfully');
        $notification = ['messege' => $notification, 'alert-type' => 'success'];

        return redirect()->route('admin.expense-categories.index')->with($notification);
    }

    public function updateStatus(Request $request, $category_id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $category = ExpenseCategory::findOrFail($category_id);
        $category->is_active = $request->status;
        $category->save();

        return response()->json(['success' => 'Status updated successfully.']);
    }
}
