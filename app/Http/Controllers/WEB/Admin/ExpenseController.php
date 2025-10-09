<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function totalExpense()
    {
        $totals = Expense::select(
            'head_user_id',
            DB::raw('SUM(CASE WHEN head_user_id = member_user_id THEN amount ELSE 0 END) as head_total'),
            DB::raw('SUM(CASE WHEN head_user_id != member_user_id THEN amount ELSE 0 END) as member_total'),
            DB::raw('SUM(amount) as grand_total')
        )
            ->groupBy('head_user_id')
            ->get();

        return view('admin.total_expenses', compact('totals'));
    }
}
