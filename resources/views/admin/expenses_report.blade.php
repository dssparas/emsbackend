@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Expense Report')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Expense Report')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active">
                        <a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a>
                    </div>
                    <div class="breadcrumb-item">{{__('admin.Expense Report')}}</div>
                </div>
            </div>
            <div class="section-body">
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <form method="GET" action="{{ route('admin.expense-report', ['headId' => request()->route('headId')]) }}" class="mb-4">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}" placeholder="From Date">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}" placeholder="To Date">
                                        </div>
                                        <div class="col-md-3">
                                            <select name="category_id" class="form-control">
                                                <option value="">{{__('admin.All Categories')}}</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->category_id }}" {{ request('category_id') == $cat->category_id ? 'selected' : '' }}>
                                                        {{ $cat->category_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <button type="submit" class="btn btn-primary">{{__('admin.Filter')}}</button>
                                            <a href="{{ route('admin.expense-report.pdf', array_merge(request()->all(), ['headId' => $headId])) }}" class="btn btn-primary">{{__('admin.Export as PDF')}}</a>
                                            <a href="{{ route('admin.expense-report', ['headId' => $headId]) }}" class="btn btn-secondary">{{__('admin.Reset')}}</a>
                                        </div>
                                    </div>
                                </form>
                                <div class="row mb-4">
                                    <div class="col-md-4">
                                        <div class="alert alert-success text-center">
                                            <strong>Total Income</strong><br>
                                            ${{ number_format($total_income, 2) }}
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="alert alert-danger text-center">
                                            <strong>{{__('admin.Total Expenses')}}</strong><br>
                                            ${{ number_format($total_expenses, 2) }}
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="alert alert-info text-center">
                                            <strong>{{__('admin.Net Balance')}}</strong><br>
                                            ${{ number_format($net_balance, 2) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="table-responsive table-invoice">
                                         <table class="table table-striped" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th>{{__('admin.Date')}}</th>
                                                <th>{{__('admin.Type')}}</th>
                                                <th>{{__('admin.Category')}}</th>
                                                <th>{{__('admin.Description')}}</th>
                                                <th>{{__('admin.Amount')}}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($expenses as $expense)
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}</td>
                                                <td>
                                                    @if($expense->head_user_id == $expense->member_user_id)
                                                        {{__('admin.Head')}} ({{ $expense->head?->user_name }})
                                                    @else
                                                        {{__('admin.Member')}} ({{ $expense->memberUser?->user_name }})
                                                    @endif
                                                </td>
                                                <td>{{ $expense->category->category_name ?? '-' }}</td>
                                                <td>{{ $expense->description }}</td>
                                                <td class="text-danger">- ${{ number_format($expense->amount, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center">{{__('admin.No transactions found.')}}</td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
