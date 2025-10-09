<!DOCTYPE html>
<html>
<head>
    <title>Expense Report - Family Expense Tracker</title>
    <style>
        /* Base Styles - PDF compatible */
        body { 
            font-family: 'DejaVu Sans', Arial, sans-serif; 
            margin: 0;
            padding: 25px;
            font-size: 12px;
            line-height: 1.4;
            color: #333333;
            background: #ffffff;
        }
        
        /* Header Section */
        .header { 
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #008dd2;
        }
        
        .logo-container {
            flex-shrink: 0;
        }
        
        .logo {
            height: 150px;
            width: auto;
            max-width: 150px;
        }
        
        .header-content {
            flex-grow: 1;
            text-align: right;
        }
        
        .header h1 { 
            margin: 0; 
            font-size: 20px;
            font-weight: bold;
            color: #008dd2;
        }
        
        .header h2 { 
            margin: 3px 0 0 0; 
            font-size: 12px;
            font-weight: normal;
            color: #666666;
        }
        
        /* Report Metadata */
        .metadata-grid {
            display: table;
            width: 100%;
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid #008dd2;
            border-collapse: collapse;
            border-radius: 4px;
        }
        
        .metadata-row {
            padding: 15px;
            display: table-row;
        }
        
        .metadata-item {
            display: table-cell;
            padding: 5px 15px;
            vertical-align: top;
            width: 33%;
        }
        
        .metadata-label {
            font-weight: bold;
            font-size: 10px;
            color: #666666;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        
        .metadata-value {
            font-weight: normal;
            font-size: 11px;
            color: #333333;
        }
        
        /* Summary Cards */
        .summary-grid { 
            display: table;
            width: 100%;
            margin-bottom: 25px;
            border-collapse: collapse;
        }
        
        .summary-card { 
            display: table-cell;
            background: white;
            padding: 15px;
            text-align: center;
            border: 1px solid #dddddd;
            width: 33%;
        }
        
        .summary-card h4 { 
            margin: 0 0 8px 0; 
            color: #666666;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .summary-card .amount { 
            font-size: 16px; 
            font-weight: bold; 
            color: #008dd2;
        }
        
        /* Section Headers */
        .section-title {
            color: #008dd2;
            padding: 10px 0 5px 0;
            margin: 20px 0 10px 0;
            font-size: 14px;
            font-weight: bold;
            border-bottom: 1px solid #008dd2;
        }
        
        /* Tables */
        .table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px;
            font-size: 11px;
        }
        
        .table th, .table td { 
            padding: 8px 10px;
            text-align: left;
            border: 1px solid #dddddd;
        }
        
        .table th { 
            background: #008dd2;
            color: white;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        
        .table tr:nth-child(even) { 
            background-color: #f8f9fa;
        }
        
        .amount-cell {
            color: #28a745;
            font-weight: bold;
            text-align: right;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .font-bold {
            font-weight: bold;
        }
        
        /* Status and Badges */
        .badge {
            display: inline-block;
            padding: 1px 6px;
            background: #008dd2;
            color: white;
            border-radius: 8px;
            font-size: 8px;
            font-weight: bold;
            margin-left: 4px;
        }
        
        .payment-method {
            display: inline-block;
            padding: 2px 6px;
            background: #f8f9fa;
            border-radius: 3px;
            font-size: 9px;
            color: #666666;
            border: 1px solid #dddddd;
        }
        
        /* Footer */
        .footer { 
            margin-top: 30px; 
            text-align: center; 
            font-size: 9px; 
            color: #999999;
            border-top: 1px solid #dddddd;
            padding-top: 10px;
        }
        
        /* Page Break */
        .page-break {
            page-break-before: always;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 30px 15px;
            color: #666666;
            background: #f8f9fa;
            border: 1px solid #dddddd;
            margin: 15px 0;
            font-style: italic;
        }
    </style>
</head>
<body>
    <!-- Header with Logo -->
    <div class="header">
        <div class="logo-container">
            @if(file_exists(public_path('images/logo.png')))
            <img src="{{ public_path('images/logo.png') }}" alt="Family Expense Tracker Logo" class="logo">
            @else
            <div style="font-size: 16px; font-weight: bold; color: #008dd2;">Family Expense Tracker</div>
            @endif
        </div>
        <div class="header-content">
            <h1>Expense Report</h1>
            <h2>Detailed Financial Summary</h2>
        </div>
    </div>

    <!-- Report Metadata -->
    <div class="metadata-grid">
        <div class="metadata-row">
            <div class="metadata-item">
                <div class="metadata-label">Report Type</div>
                <div class="metadata-value">{{ ucfirst($reportData['metadata']['report_type']) }} Report</div>
            </div>
            <div class="metadata-item">
                <div class="metadata-label">Reporting Period</div>
                <div class="metadata-value">{{ $reportData['metadata']['time_range'] }}</div>
            </div>
            <div class="metadata-item">
                <div class="metadata-label">Generated By</div>
                <div class="metadata-value">{{ $reportData['metadata']['generated_by'] }}</div>
            </div>
        </div>
        <div class="metadata-row">
            <div class="metadata-item">
                <div class="metadata-label">Generated On</div>
                <div class="metadata-value">{{ $reportData['metadata']['generated_at'] }}</div>
            </div>
           @if(isset($reportData['metadata']['member_names']) && count($reportData['metadata']['member_names']) > 0)
            <div class="metadata-item">
                <div class="metadata-label">
                    @if(count($reportData['metadata']['member_names']) === 1)
                    Member
                    @else
                    Members ({{ count($reportData['metadata']['member_names']) }})
                    @endif
                </div>
                <div class="metadata-value">
                    @if(count($reportData['metadata']['member_names']) === 1)
                    {{ $reportData['metadata']['member_names'][0] }}
                    @else
                    {{ implode(', ', $reportData['metadata']['member_names']) }}
                    @endif
                </div>
            </div>
            @endif
            @if(isset($reportData['metadata']['category_name']))
            <div class="metadata-item">
                <div class="metadata-label">Category Filter</div>
                <div class="metadata-value">{{ $reportData['metadata']['category_name'] }}</div>
            </div>
            @endif
            <div class="metadata-item">
                <div class="metadata-label">Total Records</div>
                <div class="metadata-value">{{ $reportData['summary']['expense_count'] }} expenses</div>
            </div>
        </div>
    </div>

    <!-- Key Metrics -->
    <div class="summary-grid">
        <div class="summary-card">
            <h4>Total Amount</h4>
            <div class="amount">${{ number_format($reportData['summary']['total_amount'], 2) }}</div>
        </div>
        <div class="summary-card">
            <h4>Total Expenses</h4>
            <div class="amount">{{ $reportData['summary']['expense_count'] }}</div>
        </div>
        <div class="summary-card">
            <h4>Average per Expense</h4>
            <div class="amount">${{ number_format($reportData['summary']['average_expense'], 2) }}</div>
        </div>
    </div>

    <!-- Expense Details -->
    <div class="section-title">Expense Details</div>
    
    @if($reportData['expenses']->count() > 0)
    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Member</th>
                <th>Category</th>
                <th class="text-right">Amount</th>
                <th>Payment Method</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['expenses'] as $expense)
            <tr>
                <td>{{ \Carbon\Carbon::parse($expense->expense_date)->format('M d, Y') }}</td>
                <td>
                    {{ $expense->memberUser ? $expense->memberUser->user_name : 'Unknown Member' }}
                    @if($expense->member_user_id == $reportData['metadata']['user_id'])
                        <span class="badge">You</span>
                    @endif
                </td>
                <td>{{ $expense->category ? $expense->category->category_name : ($expense->customCategory ? $expense->customCategory->category_name : 'Uncategorized') }}</td>
                <td class="amount-cell">${{ number_format($expense->amount, 2) }}</td>
                <td>
                    <span class="payment-method">
                        {{ $expense->payment_method }}
                    </span>
                </td>
                <td>{{ $expense->description ?: '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <div class="empty-state">
        No expenses found for the selected criteria.
    </div>
    @endif

    <!-- Analysis Sections -->
    @if($reportData['expenses']->count() > 0)
    
    <!-- Category Breakdown -->
    <div class="section-title">Expenses by Category</div>
    <table class="table">
        <thead>
            <tr>
                <th>Category</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Percentage</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['category_breakdown'] as $category => $breakdown)
            <tr>
                <td>{{ $category }}</td>
                <td class="text-right font-bold">${{ number_format($breakdown['total'], 2) }}</td>
                <td class="text-right">{{ number_format($breakdown['percentage'], 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Payment Method Breakdown -->
    <div class="section-title">Payment Methods</div>
    <table class="table">
        <thead>
            <tr>
                <th>Method</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Count</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['payment_method_breakdown'] as $method => $breakdown)
            <tr>
                <td>{{ $method }}</td>
                <td class="text-right font-bold">${{ number_format($breakdown['total'], 2) }}</td>
                <td class="text-right">{{ $breakdown['count'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Member Breakdown -->
    @if(isset($reportData['member_breakdown']) && count($reportData['member_breakdown']) > 0)
    <div class="section-title">Expenses by Family Member</div>
    <table class="table">
        <thead>
            <tr>
                <th>Member</th>
                <th class="text-right">Total Amount</th>
                <th class="text-right">Expense Count</th>
                <th class="text-right">Average</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reportData['member_breakdown'] as $member)
            <tr>
                <td>{{ $member['member_name'] }}</td>
                <td class="text-right font-bold">${{ number_format($member['total_amount'], 2) }}</td>
                <td class="text-right">{{ $member['expense_count'] }}</td>
                <td class="text-right">${{ number_format($member['average_expense'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @endif

    <div class="footer">
        <p>Family Expense Tracker • Generated on {{ date('F j, Y \a\t g:i A') }} • Page 1 of 1</p>
        <p>Confidential Report - For authorized use only</p>
    </div>
</body>
</html>