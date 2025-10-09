<?php

namespace App\Http\Controllers;

use App\Models\CustomCategory;
use App\Models\Expense;
use App\Models\ExpenseUser;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Exports\Traits\PdfExportTrait;
use App\Exports\Traits\ExcelExportTrait;
use App\Services\ExpenseReportService;

class ExpenseController extends Controller
{
    use PdfExportTrait, ExcelExportTrait;

    protected $reportService;

    public function __construct(ExpenseReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $query = Expense::with(['category', 'customCategory', 'memberUser']);

        if ($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') {
            $filter = $request->query('filter', 'all');
            $memberId = $request->query('member_id');
            $categoryId = $request->query('category_id');
            $customCategoryId = $request->query('custom_category_id');
            $categoryType = $request->query('category_type'); // 'predefined' or 'custom'

            if ($filter === 'personal') {
                $query->where('member_user_id', $user->user_id);
            } elseif ($filter === 'members') {
                $query->where('head_user_id', $user->user_id)
                    ->where('member_user_id', '!=', $user->user_id);

                if ($memberId) {
                    $familyMember = ExpenseUser::where('user_id', $memberId)
                        ->whereHas('memberFamily', function ($query) use ($user) {
                            $query->where('head_user_id', $user->user_id);
                        })->first();
                    if (! $familyMember) {
                        return response()->json(['message' => 'Member not found in your family'], 404);
                    }
                    $query->where('member_user_id', $memberId);
                }
            } else {
                $query->where(function ($q) use ($user) {
                    $q->where('head_user_id', $user->user_id)
                        ->orWhere('member_user_id', $user->user_id);
                });
            }

            // Category filtering
            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            if ($customCategoryId) {
                $query->where('custom_category_id', $customCategoryId);
            }

            // Filter by category type
            if ($categoryType) {
                $query->where('category_type', $categoryType);
            }
        } else {
            // Family Member
            $query->where('member_user_id', $user->user_id);

            $categoryId = $request->query('category_id');
            $customCategoryId = $request->query('custom_category_id');
            $categoryType = $request->query('category_type');

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            if ($customCategoryId) {
                $query->where('custom_category_id', $customCategoryId);
            }

            if ($categoryType) {
                $query->where('category_type', $categoryType);
            }
        }

        // Additional filters that work for all users
        $categoryName = $request->query('category_name');
        if ($categoryName) {
            $query->where(function ($q) use ($categoryName) {
                $q->whereHas('category', function ($q) use ($categoryName) {
                    $q->where('category_name', 'like', "%{$categoryName}%");
                })->orWhereHas('customCategory', function ($q) use ($categoryName) {
                    $q->where('category_name', 'like', "%{$categoryName}%");
                });
            });
        }

        $expenses = $query->orderBy('expense_date', 'desc')->get()
            ->map(function ($expense) {
                return [
                    'expense_id' => $expense->expense_id,
                    'head_user_id' => $expense->head_user_id,
                    'member_user_id' => $expense->member_user_id,
                    'category_id' => $expense->category_id,
                    'custom_category_id' => $expense->custom_category_id,
                    'category_type' => $expense->category_type,
                    'category_name' => $expense->category_name,
                    'amount' => $expense->amount,
                    'description' => $expense->description,
                    'expense_date' => $expense->expense_date,
                    'payment_method' => $expense->payment_method,
                    'member_user' => $expense->memberUser,
                    'created_at' => $expense->created_at,
                    'updated_at' => $expense->updated_at,
                ];
            });

        return response()->json($expenses);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        // Validate the request
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'expense_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
            'category_id' => 'required_without:custom_category_name|exists:expense_categories,category_id',
            'custom_category_name' => 'required_without:category_id|string|max:50',
            'member_user_id' => 'nullable|exists:expense_user,user_id',
        ], [
            'category_id.required_without' => 'Please select a category or enter a custom category.',
            'custom_category_name.required_without' => 'Please select a category or enter a custom category.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // Authorization: Members cannot add expenses for others
        if ($user->role->role_name === 'Family Member') {
            if (isset($validated['member_user_id']) && $validated['member_user_id'] != $user->user_id) {
                return response()->json([
                    'message' => 'Unauthorized: Family members can only add expenses for themselves',
                ], 403);
            }
        }

        return DB::transaction(function () use ($validated, $user) {
            // Determine head_user_id based on user role
            if ($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') {
                $headUserId = $user->user_id;
            } else {
                if (! $user->memberFamily) {
                    return response()->json(['message' => 'User is not associated with any family'], 422);
                }
                $headUserId = $user->memberFamily->head_user_id;
            }

            // Determine member user ID
            $memberUserId = $user->user_id;

            // Handle member assignment for Head/Admin
            if (($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') &&
                isset($validated['member_user_id'])) {

                $targetMember = ExpenseUser::where('user_id', $validated['member_user_id'])
                    ->with('role')
                    ->first();

                // Authorization: Prevent adding expenses for Head/Admin
                if ($targetMember &&
                    ($targetMember->role->role_name === 'Family Head' ||
                     $targetMember->role->role_name === 'Family Admin')) {
                    return response()->json([
                        'message' => 'Unauthorized: Cannot add expenses for Family Head or Admin',
                    ], 403);
                }

                // Verify family membership
                $familyMember = ExpenseUser::where('user_id', $validated['member_user_id'])
                    ->whereHas('memberFamily', function ($query) use ($headUserId) {
                        $query->where('head_user_id', $headUserId);
                    })->first();

                if (! $familyMember) {
                    return response()->json(['message' => 'The selected family member does not belong to your family'], 422);
                }

                $memberUserId = $validated['member_user_id'];
            }

            // Handle category - either predefined or custom
            $categoryId = null;
            $customCategoryId = null;
            $categoryType = 'predefined';

            if (isset($validated['custom_category_name'])) {
                // Create or find custom category for the current user
                $customCategory = CustomCategory::firstOrCreate(
                    [
                        'category_name' => $validated['custom_category_name'],
                        'user_id' => $user->user_id,
                    ]
                );

                $customCategoryId = $customCategory->custom_category_id;
                $categoryType = 'custom';
            } else {
                $categoryId = $validated['category_id'];
            }

            // Create expense data
            $expenseData = [
                'head_user_id' => $headUserId,
                'member_user_id' => $memberUserId,
                'category_id' => $categoryId, // This can be null now
                'custom_category_id' => $customCategoryId,
                'category_type' => $categoryType,
                'amount' => $validated['amount'],
                'description' => $validated['description'] ?? null,
                'expense_date' => $validated['expense_date'],
                'payment_method' => $validated['payment_method'],
            ];

            $expense = Expense::create($expenseData);

            // Notification logic
            $this->createExpenseNotifications($user, $expense, $validated['amount'], $memberUserId, $headUserId);

            $expense->load('category', 'customCategory', 'memberUser');

            return response()->json([
                'expense_id' => $expense->expense_id,
                'head_user_id' => $expense->head_user_id,
                'member_user_id' => $expense->member_user_id,
                'category_id' => $expense->category_id,
                'custom_category_id' => $expense->custom_category_id,
                'category_type' => $expense->category_type,
                'category_name' => $expense->category_name,
                'amount' => $expense->amount,
                'description' => $expense->description,
                'expense_date' => $expense->expense_date,
                'payment_method' => $expense->payment_method,
                'member_user' => $expense->memberUser,
                'created_at' => $expense->created_at,
                'updated_at' => $expense->updated_at,
            ], 201);
        });
    }

    public function show($id)
    {
        $user = Auth::user();
        $expense = Expense::with(['category', 'customCategory', 'memberUser'])->findOrFail($id);

        if ($user->role->role_name === 'Family Member' && $expense->member_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') &&
            $expense->head_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'expense_id' => $expense->expense_id,
            'head_user_id' => $expense->head_user_id,
            'member_user_id' => $expense->member_user_id,
            'category_id' => $expense->category_id,
            'custom_category_id' => $expense->custom_category_id,
            'category_type' => $expense->category_type,
            'category_name' => $expense->category_name,
            'amount' => $expense->amount,
            'description' => $expense->description,
            'expense_date' => $expense->expense_date,
            'payment_method' => $expense->payment_method,
            'member_user' => $expense->memberUser,
            'created_at' => $expense->created_at,
            'updated_at' => $expense->updated_at,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $expense = Expense::findOrFail($id);

        // Authorization check (same as above)
        if ($user->role->role_name === 'Family Member' && $expense->member_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') &&
            $expense->head_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Base validation rules
        $validationRules = [
            'amount' => 'sometimes|required|numeric|min:0',
            'description' => 'nullable|string',
            'expense_date' => 'sometimes|required|date',
            'payment_method' => 'sometimes|required|string|max:50',
            'member_user_id' => 'sometimes|required|exists:expense_user,user_id',
        ];

        // Only add category validation if category fields are present
        if ($request->has('category_id') || $request->has('custom_category_name')) {
            $validationRules['category_id'] = 'required_without:custom_category_name|exists:expense_categories,category_id';
            $validationRules['custom_category_name'] = 'required_without:category_id|string|max:50';
        }

        $validator = Validator::make($request->all(), $validationRules, [
            'category_id.required_without' => 'Please select a category or enter a custom category.',
            'custom_category_name.required_without' => 'Please select a category or enter a custom category.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        return DB::transaction(function () use ($request, $validated, $expense, $user) {
            // If Family Head/Admin is changing the member_user_id
            if (($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') &&
                isset($validated['member_user_id'])) {

                $targetMember = ExpenseUser::where('user_id', $validated['member_user_id'])
                    ->with('role')
                    ->first();

                // Authorization: Prevent assigning expenses to Head/Admin
                if ($targetMember &&
                    ($targetMember->role->role_name === 'Family Head' ||
                     $targetMember->role->role_name === 'Family Admin')) {
                    return response()->json([
                        'message' => 'Unauthorized: Cannot assign expenses to Family Head or Admin',
                    ], 403);
                }

                $familyMember = ExpenseUser::where('user_id', $validated['member_user_id'])
                    ->whereHas('memberFamily', function ($query) use ($expense) {
                        $query->where('head_user_id', $expense->head_user_id);
                    })->first();

                if (! $familyMember) {
                    return response()->json(['message' => 'The selected family member does not belong to your family'], 422);
                }
            }

            $updateData = [];
            if ($request->has('amount')) {
                $updateData['amount'] = $validated['amount'];
            }
            if ($request->has('description')) {
                $updateData['description'] = $validated['description'];
            }
            if ($request->has('expense_date')) {
                $updateData['expense_date'] = $validated['expense_date'];
            }
            if ($request->has('payment_method')) {
                $updateData['payment_method'] = $validated['payment_method'];
            }
            if (isset($validated['member_user_id'])) {
                $updateData['member_user_id'] = $validated['member_user_id'];
            }

            // Handle category update ONLY if category fields are provided
            if (isset($validated['custom_category_name'])) {
                // Create or find custom category for the current user
                $customCategory = CustomCategory::firstOrCreate(
                    [
                        'category_name' => $validated['custom_category_name'],
                        'user_id' => $user->user_id,
                    ]
                );

                $updateData['custom_category_id'] = $customCategory->custom_category_id;
                $updateData['category_id'] = null;
                $updateData['category_type'] = 'custom';
            } elseif (isset($validated['category_id'])) {
                $updateData['category_id'] = $validated['category_id'];
                $updateData['custom_category_id'] = null;
                $updateData['category_type'] = 'predefined';
            }
            // If no category fields provided, keep the existing category

            $expense->update($updateData);
            $expense->load('category', 'customCategory', 'memberUser');

            return response()->json([
                'expense_id' => $expense->expense_id,
                'head_user_id' => $expense->head_user_id,
                'member_user_id' => $expense->member_user_id,
                'category_id' => $expense->category_id,
                'custom_category_id' => $expense->custom_category_id,
                'category_type' => $expense->category_type,
                'category_name' => $expense->category_name,
                'amount' => $expense->amount,
                'description' => $expense->description,
                'expense_date' => $expense->expense_date,
                'payment_method' => $expense->payment_method,
                'member_user' => $expense->memberUser,
                'created_at' => $expense->created_at,
                'updated_at' => $expense->updated_at,
            ]);
        });
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $expense = Expense::findOrFail($id);

        if ($user->role->role_name === 'Family Member' && $expense->member_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') &&
            $expense->head_user_id !== $user->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $expense->delete();

        return response()->json(['message' => 'Expense deleted successfully']);
    }

    // Helper method for notifications
    private function createExpenseNotifications($user, $expense, $amount, $memberUserId, $headUserId)
    {
        if ($user->user_id === $memberUserId) {
            // Member added their own expense - notify head (if member is not the head)
            if ($user->user_id !== $headUserId) {
                $headUser = ExpenseUser::find($headUserId);
                Notification::create([
                    'user_id' => $headUserId,
                    'title' => 'New Expense Added',
                    'message' => "{$user->user_name} added a new expense of {$amount}",
                    'is_read' => false,
                ]);
            }
        } else {
            // Head/Admin added expense for member - notify the member
            $memberUser = ExpenseUser::find($memberUserId);
            Notification::create([
                'user_id' => $memberUserId,
                'title' => 'Expense Added on Your Behalf',
                'message' => "{$user->user_name} added an expense of {$amount} on your behalf",
                'is_read' => false,
            ]);

            // Also notify the head if the admin added the expense (and admin is not the head)
            if (($user->role->role_name === 'Family Admin') && $user->user_id !== $headUserId) {
                Notification::create([
                    'user_id' => $headUserId,
                    'title' => 'Expense Added by Admin',
                    'message' => "{$user->user_name} added an expense of {$amount} for {$memberUser->user_name}",
                    'is_read' => false,
                ]);
            }
        }
    }

    // Optional: Helper method to get family members for the head/admin to select from
    public function getFamilyMembers()
    {
        $user = Auth::user();

        if (! ($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Exclude Head and Admin from the list to prevent adding expenses for them
        $familyMembers = ExpenseUser::whereHas('memberFamily', function ($query) use ($user) {
            $query->where('head_user_id', $user->user_id);
        })
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Family Member'); // Only get regular members
            })
            ->with('role')
            ->get();

        return response()->json($familyMembers);
    }

    // New method to get user's custom categories
    public function getCustomCategories()
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $customCategories = CustomCategory::where('user_id', $user->user_id)->get();

        return response()->json($customCategories);
    }

    /**
     * Get available family members for reporting
     */
    public function getReportMembers()
    {
        $user = Auth::user();
        
        if (!($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $members = $this->reportService->getFamilyMembersForReport();
        
        return response()->json($members);
    }

    /**
     * Generate expense report
     */
    public function generateReport(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'report_type' => 'required|in:personal,member,family',
            'format' => 'required|in:pdf,excel',
            'period' => 'required|in:daily,weekly,monthly,yearly,custom,all',
            'member_id' => 'nullable|array',
            'member_id.*' => 'exists:expense_user,user_id',
            'category_id' => 'nullable|exists:expense_categories,category_id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        // Authorization checks
        if ($user->role->role_name === 'Family Member') {
            if ($request->report_type !== 'personal') {
                return response()->json(['message' => 'Unauthorized: Family members can only generate personal reports'], 403);
            }
        }

        if ($request->report_type === 'member' && (!$request->member_id || empty($request->member_id))) {
            return response()->json(['message' => 'At least one Member ID is required for member reports'], 422);
        }

        // Verify members belong to family (for head/admin)
        if ($request->report_type === 'member' && $request->member_id) {
            if ($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') {
                $invalidMembers = [];
                foreach ($request->member_id as $memberId) {
                    $familyMember = ExpenseUser::where('user_id', $memberId)
                        ->whereHas('memberFamily', function ($query) use ($user) {
                            $query->where('head_user_id', $user->user_id);
                        })->first();

                    if (!$familyMember) {
                        $invalidMembers[] = $memberId;
                    }
                }

                if (!empty($invalidMembers)) {
                    return response()->json([
                        'message' => 'Some members not found in your family',
                        'invalid_members' => $invalidMembers
                    ], 422);
                }
            }
        }

        $filters = $request->only(['report_type', 'period', 'member_id', 'category_id', 'start_date', 'end_date']);
        $reportData = $this->reportService->generateReportData($filters);

        $filename = $this->generateFilename($request->report_type, $request->period, $request->member_id, $request->category_id);

        if ($request->format === 'pdf') {
            return $this->exportToPdf($reportData, $request->report_type, $filename);
        } else {
            return $this->exportToExcel($reportData, $filename);
        }
    }

    /**
     * Get report summary (for preview without download)
     */
    public function getReportSummary(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'report_type' => 'required|in:personal,member,family',
            'period' => 'required|in:daily,weekly,monthly,yearly,custom,all',
            'member_id' => 'nullable|array',
            'member_id.*' => 'exists:expense_user,user_id',
            'category_id' => 'nullable|exists:expense_categories,category_id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        // Authorization checks
        if ($user->role->role_name === 'Family Member') {
            if ($request->report_type !== 'personal') {
                return response()->json(['message' => 'Unauthorized: Family members can only generate personal reports'], 403);
            }
        }
        
        if ($request->report_type === 'member' && (!$request->member_id || empty($request->member_id))) {
            return response()->json(['message' => 'At least one Member ID is required for member reports'], 422);
        }

        $filters = $request->only(['report_type', 'period', 'member_id', 'category_id', 'start_date', 'end_date']);
        $reportData = $this->reportService->generateReportData($filters);

        return response()->json($reportData);
    }

    private function generateFilename($reportType, $period, $memberIds = null, $categoryId = null)
    {
        $user = Auth::user();
        $filename = $reportType . '_expense_report_' . $period;

        if ($reportType === 'member' && $memberIds) {
            if (is_array($memberIds) && count($memberIds) > 0) {
                if (count($memberIds) === 1) {
                    $member = ExpenseUser::find($memberIds[0]);
                    $filename .= '_' . str_replace(' ', '_', $member->user_name);
                } else {
                    $filename .= '_multiple_members';
                }
            }
        } elseif ($reportType === 'personal') {
            $filename .= '_' . str_replace(' ', '_', $user->user_name);
        }

        // Add category to filename if specified
        if ($categoryId) {
            $category = \App\Models\ExpenseCategory::find($categoryId);
            if ($category) {
                $filename .= '_' . str_replace(' ', '_', $category->category_name);
            }
        }

        $filename .= '_' . now()->format('Y_m_d_H_i_s');

        return $filename;
    }
}
