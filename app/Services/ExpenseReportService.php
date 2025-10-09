<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpenseReportService
{
    public function generateReportData($filters)
    {
        $user = Auth::user();
        $query = Expense::with(['category', 'memberUser']);

        // Apply time period filter
        $query = $this->applyTimeFilter($query, $filters['period'] ?? 'all', $filters['start_date'] ?? null, $filters['end_date'] ?? null);

        // Apply category filter if provided
        if (isset($filters['category_id']) && $filters['category_id']) {
            $query->where('category_id', $filters['category_id']);
        }

        // Apply user-based filtering
        if ($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin') {
            if ($filters['report_type'] === 'personal') {
                $query->where('member_user_id', $user->user_id);
            } elseif ($filters['report_type'] === 'member' && isset($filters['member_id'])) {
                // Handle multiple member IDs
                if (is_array($filters['member_id']) && !empty($filters['member_id'])) {
                    $query->whereIn('member_user_id', $filters['member_id'])
                          ->where('head_user_id', $user->user_id);
                }
            } elseif ($filters['report_type'] === 'family') {
                $query->where('head_user_id', $user->user_id);
            }
        } else {
            $query->where('member_user_id', $user->user_id);
        }

        $expenses = $query->orderBy('expense_date', 'desc')->get();

        return $this->formatEnhancedReportData($expenses, $filters, $user);
    }

    private function formatEnhancedReportData($expenses, $filters, $user)
    {
        $totalAmount = $expenses->sum('amount');
        $expenseCount = $expenses->count();

        // Category breakdown - FIXED: Handle null category names
        $categoryBreakdown = $expenses->groupBy(function($expense) {
            return $expense->category ? $expense->category->category_name : 'Uncategorized';
        })->map(function ($categoryExpenses, $categoryName) use ($totalAmount) {
            $categoryTotal = $categoryExpenses->sum('amount');
            return [
                'total' => $categoryTotal,
                'count' => $categoryExpenses->count(),
                'percentage' => $totalAmount > 0 ? round(($categoryTotal / $totalAmount) * 100, 2) : 0
            ];
        })->sortByDesc('total');

        // Payment method breakdown
        $paymentMethodBreakdown = $expenses->groupBy('payment_method')
            ->map(function ($methodExpenses, $method) use ($totalAmount) {
                $methodTotal = $methodExpenses->sum('amount');
                return [
                    'total' => $methodTotal,
                    'count' => $methodExpenses->count(),
                    'percentage' => $totalAmount > 0 ? round(($methodTotal / $totalAmount) * 100, 2) : 0
                ];
            })
            ->sortByDesc('total');

        // Member breakdown (for family reports and member reports with multiple members) - FIXED
        $memberBreakdown = null;
        if ($filters['report_type'] === 'family' || 
            ($filters['report_type'] === 'member' && isset($filters['member_id']) && count($filters['member_id']) > 1)) {
            
            $memberBreakdown = $expenses->groupBy(function($expense) {
                return $expense->memberUser ? $expense->memberUser->user_name : 'Unknown Member';
            })->map(function ($memberExpenses, $memberName) {
                $memberTotal = $memberExpenses->sum('amount');
                $memberCount = $memberExpenses->count();
                return [
                    'member_name' => $memberName,
                    'total_amount' => $memberTotal,
                    'expense_count' => $memberCount,
                    'average_expense' => $memberCount > 0 ? round($memberTotal / $memberCount, 2) : 0
                ];
            })
            ->sortByDesc('total_amount')
            ->values();
        }

        // Monthly trend (for periods longer than a month)
        $monthlyTrend = $this->getMonthlyTrend($expenses);

        // Add metadata about applied filters
        $metadata = [
            'report_type' => $filters['report_type'] ?? 'personal',
            'period' => $filters['period'] ?? 'all',
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'member_ids' => $filters['member_id'] ?? null,
            'generated_by' => $user->user_name,
            'generated_at' => now()->format('F j, Y \a\t g:i A'),
            'user_id' => $user->user_id
        ];

        // Add category name to metadata if category filter is applied
        if (isset($filters['category_id']) && $filters['category_id']) {
            $category = \App\Models\ExpenseCategory::find($filters['category_id']);
            $metadata['category_name'] = $category ? $category->category_name : null;
        }

        // Add member names to metadata if member filter is applied
        if (isset($filters['member_id']) && $filters['member_id']) {
            $memberNames = [];
            foreach ($filters['member_id'] as $memberId) {
                $member = ExpenseUser::find($memberId);
                if ($member) {
                    $memberNames[] = $member->user_name;
                }
            }
            $metadata['member_names'] = $memberNames;
            $metadata['selected_members_count'] = count($memberNames);
        }

        // Generate time range description
        $metadata['time_range'] = $this->generateTimeRangeDescription($filters);

        return [
            'expenses' => $expenses,
            'summary' => [
                'total_amount' => $totalAmount,
                'expense_count' => $expenseCount,
                'average_expense' => $expenseCount > 0 ? round($totalAmount / $expenseCount, 2) : 0,
                'period' => $filters['period'] ?? 'all',
                'start_date' => $filters['start_date'] ?? null,
                'end_date' => $filters['end_date'] ?? null,
                'category_filter' => $metadata['category_name'] ?? null,
                'member_filter' => $metadata['member_names'] ?? null,
                'selected_members_count' => $metadata['selected_members_count'] ?? null,
            ],
            'category_breakdown' => $categoryBreakdown,
            'payment_method_breakdown' => $paymentMethodBreakdown,
            'member_breakdown' => $memberBreakdown,
            'monthly_trend' => $monthlyTrend,
            'metadata' => $metadata,
        ];
    }

    private function generateTimeRangeDescription($filters)
    {
        $period = $filters['period'] ?? 'all';
        $startDate = $filters['start_date'] ?? null;
        $endDate = $filters['end_date'] ?? null;

        switch ($period) {
            case 'daily':
                return 'Today - ' . Carbon::now()->format('F j, Y');
            case 'weekly':
                return 'This Week - ' . Carbon::now()->startOfWeek()->format('M j') . ' to ' . Carbon::now()->endOfWeek()->format('M j, Y');
            case 'monthly':
                return 'This Month - ' . Carbon::now()->format('F Y');
            case 'yearly':
                return 'This Year - ' . Carbon::now()->format('Y');
            case 'custom':
                if ($startDate && $endDate) {
                    return 'Custom Period - ' . Carbon::parse($startDate)->format('M j, Y') . ' to ' . Carbon::parse($endDate)->format('M j, Y');
                }
                return 'Custom Period';
            default:
                return 'All Time';
        }
    }

    private function getMonthlyTrend($expenses)
    {
        if ($expenses->isEmpty()) {
            return [];
        }

        return $expenses->groupBy(function ($expense) {
            return Carbon::parse($expense->expense_date)->format('Y-m');
        })->map(function ($monthExpenses, $month) {
            return [
                'month' => Carbon::parse($month . '-01')->format('F Y'),
                'total' => $monthExpenses->sum('amount'),
                'count' => $monthExpenses->count()
            ];
        })->sortByDesc('month')->values();
    }

    private function applyTimeFilter($query, $period, $startDate = null, $endDate = null)
    {
        $now = Carbon::now();

        switch ($period) {
            case 'daily':
                $query->whereDate('expense_date', $now->toDateString());
                break;
            case 'weekly':
                $query->whereBetween('expense_date', [
                    $now->startOfWeek()->toDateString(),
                    $now->endOfWeek()->toDateString()
                ]);
                break;
            case 'monthly':
                $query->whereBetween('expense_date', [
                    $now->startOfMonth()->toDateString(),
                    $now->endOfMonth()->toDateString()
                ]);
                break;
            case 'yearly':
                $query->whereBetween('expense_date', [
                    $now->startOfYear()->toDateString(),
                    $now->endOfYear()->toDateString()
                ]);
                break;
            case 'custom':
                if ($startDate && $endDate) {
                    $query->whereBetween('expense_date', [
                        Carbon::parse($startDate)->toDateString(),
                        Carbon::parse($endDate)->toDateString()
                    ]);
                }
                break;
            default:
                // 'all' - no date filter
                break;
        }

        return $query;
    }

    public function getFamilyMembersForReport()
    {
        $user = Auth::user();
        
        if (!($user->role->role_name === 'Family Head' || $user->role->role_name === 'Family Admin')) {
            return collect([]);
        }

        return ExpenseUser::whereHas('memberFamily', function ($query) use ($user) {
            $query->where('head_user_id', $user->user_id);
        })
        ->with('role')
        ->get();
    }
}