<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseUser;

class FamilyMemberController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index()
    {
        $familyMembers = ExpenseUser::where('role_id', 2)->get();

        return view('admin.family_members', compact('familyMembers'));
    }
}
