<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ExpenseUser;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    // Constant for the Family Head role
    const ROLE_FAMILY_HEAD = 'Family Head';

    /**
     * Get all roles
     */
    public function getRoles(Request $request)
    {
        $roles = Role::all();

        return response()->json([
            'message' => 'Success',
            'roles' => $roles,
        ], 200);
    }

    /**
     * Add a new role (only Family Head can do this)
     */
    public function addRole(Request $request)
    {
        $user = $this->authenticate($request);

        if (! $user) {
            return response()->json([
                'message' => 'Unauthorized - Invalid credentials',
            ], 401);
        }

        $userRole = Role::find($user->role_id);

        if (! $userRole || strtolower($userRole->role_name) !== strtolower(self::ROLE_FAMILY_HEAD)) {
            return response()->json([
                'message' => 'Forbidden - Only Family Head can add new role',
            ], 403);
        }

        // Manual validation without throwing exception
        $validator = Validator::make($request->all(), [
            'role_name' => 'required|string|max:50|unique:roles,role_name',
        ], [
            'role_name.required' => 'Role name is required',
            'role_name.unique' => 'Role already exists',
        ]);

        if ($validator->fails()) {
            // Return custom JSON instead of throwing an exception
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 400);
        }

        $validated = $validator->validated();

        // Create new role
        $newRole = Role::create([
            'role_name' => $validated['role_name'],
        ]);

        return response()->json([
            'message' => 'Role added successfully',
            'data' => $newRole,
        ], 200);
    }

    /**
     * Authenticate user using headers
     */
    private function authenticate(Request $request)
    {
        $email = $request->header('username');
        $password = $request->header('password');

        if (! $email || ! $password) {
            return null;
        }

        $user = ExpenseUser::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }
}
