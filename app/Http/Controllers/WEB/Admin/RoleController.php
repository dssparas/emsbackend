<?php

namespace App\Http\Controllers\WEB\Admin;

use App\Models\Role;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index()
    {
        $roles = Role::all();
        return view('admin.roles', compact('roles'));

    }
    public function updateStatus(Request $request, $role_id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $role = Role::findOrFail($role_id);
        $role->is_active = $request->status;
        $role->save();

        return response()->json(['success' => 'Status updated successfully.']);
    }

}
