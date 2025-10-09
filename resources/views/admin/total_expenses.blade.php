@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Total Expense')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Total Expense')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
                    <div class="breadcrumb-item">{{__('admin.Total Expense')}}</div>
                </div>
            </div>
            <div class="section-body">
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive table-invoice">
                                    <table class="table table-striped" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th width="5%">{{__('admin.ID')}}</th>
                                                <th width="10%">{{__('admin.Family Head Name')}}</th>
                                                <th width="10%">{{__('admin.Family Total')}}</th>
                                                <th width="10%">{{__('admin.Head Total')}}</th>
                                                <th width="10%">{{__('admin.Members Total')}}</th>
                                                <th width="20%">{{__('admin.Action')}}</th>
                                            </tr>
                                            <tbody>
                                                @foreach($totals as $index => $row)
                                                    @php
                                                        $head = \App\Models\ExpenseUser::find($row->head_user_id);
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $index+1 }}</td>
                                                        <td>{{ $head?->user_name}}</td>
                                                        <td><strong>{{ $row->grand_total }}</strong></td>
                                                        <td>{{ $row->head_total }}</td>
                                                        <td>{{ $row->member_total }}</td>
                                                       
                                                        <td>
                                                            <a href="{{ route('admin.head_expenses.index', $head->user_id) }}"class="btn btn-primary btn-sm">{{__('admin.View My Expense')}}</a>
                                                            <a href="{{ route('admin.member_expenses.index', $head->user_id) }}" class="btn btn-primary btn-sm">{{__('admin.View Member Expense')}}</a>
                                                            <a href="{{ route('admin.expense-report',$head->user_id) }}" class="btn btn-primary btn-sm">
                                                                <i class="fas fa-file-invoice-dollar"></i>
                                                                {{__('admin.Report')}}
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                @if($totals->isEmpty())
                                                    <tr>
                                                        <td colspan="3" class="text-center">{{__('admin.No Total Expense found')}}</td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </thead>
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
