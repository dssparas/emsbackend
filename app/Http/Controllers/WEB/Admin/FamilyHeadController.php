<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseUser;
use Illuminate\Support\Facades\DB;

class FamilyHeadController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index()
    {
        $familyHeads = ExpenseUser::where('role_id', 1)->get();

        return view('admin.family_heads', compact('familyHeads'));
    }

    public function members($id)
    {
        $head = ExpenseUser::where('user_id', $id)->firstOrFail();

        $members = DB::table('family_user')
            ->join('expense_user', 'family_user.member_user_id', '=', 'expense_user.user_id')
            ->where('family_user.head_user_id', $id)
            ->select('expense_user.*')
            ->get();

        return view('admin.family_heads_members', compact('head', 'members'));
    }
}
