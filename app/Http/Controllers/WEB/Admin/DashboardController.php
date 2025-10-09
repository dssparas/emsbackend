<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\User;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function dashobard()
    {
        $setting = Setting::first();
        $users = User::all();

        $today_expense = Expense::whereDate('expense_date', today())->sum('amount');
        $month_expense = Expense::whereMonth('expense_date', today()->month)
            ->whereYear('expense_date', today()->year)
            ->sum('amount');
        $year_expense = Expense::whereYear('expense_date', today()->year)->sum('amount');
        $total_expense = Expense::sum('amount');

        return view('admin.dashboard')->with([
            'setting' => $setting,
            'users' => $users->count(),
            'today_expense' => $today_expense,
            'month_expense' => $month_expense,
            'year_expense' => $year_expense,
            'total_expense' => $total_expense,
        ]);
    }
}