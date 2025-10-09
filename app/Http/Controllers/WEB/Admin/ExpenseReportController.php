<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ExpenseReportController extends Controller
{
    public function index(Request $request, $headId)
    {
        $query = Expense::with('category', 'head', 'memberUser')
            ->where('head_user_id', $headId);

        if ($request->filled('from_date')) {
            $query->whereDate('expense_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('expense_date', '<=', $request->to_date);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $expenses = $query->orderBy('expense_date', 'desc')->get();

        $total_income = 0;
        $total_expenses = (clone $query)->sum('amount');
        $net_balance = $total_income - $total_expenses;

        $categories = ExpenseCategory::all();

        return view('admin.expenses_report', compact(
            'expenses', 'categories', 'total_income', 'total_expenses', 'net_balance', 'headId'
        ));
    }

    public function exportPdf(Request $request, $headId)
    {
        $query = Expense::with('category', 'head', 'memberUser')->where('head_user_id', $headId);

        if ($request->filled('from_date')) {
            $query->whereDate('expense_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('expense_date', '<=', $request->to_date);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $expenses = $query->orderBy('expense_date', 'desc')->get();
        $total_income = 0;
        $total_expenses = (clone $query)->sum('amount');
        $net_balance = $total_income - $total_expenses;

        $setting = Setting::first();
        $pdf = Pdf::loadView('admin.expenses_report_pdf', [
            'expenses' => $expenses,
            'total_income' => $total_income,
            'total_expenses' => $total_expenses,
            'net_balance' => $net_balance,
            'setting' => $setting,
        ]);

        return $pdf->download('expense_report.pdf');
    }
}
