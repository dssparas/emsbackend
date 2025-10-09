@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Member Expense')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Member Expense')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
                    <div class="breadcrumb-item">{{__('admin.Total Expense')}}</div>
                    <div class="breadcrumb-item">{{__('admin.Head Expense')}}</div>
                    <div class="breadcrumb-item">{{__('admin.Member Expense')}}</div>

                </div>
            </div>
            <div class="section-body">
                <a href="{{ route('admin.total_expenses') }}" class="btn btn-primary">
                    <i class="fas fa-list"></i> {{__('admin.Total Expense')}}
                </a>
                <a href="{{ route('admin.member_expenses.create', $headId) }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> {{ __('admin.Add Member Expense') }}
                </a>
                
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive table-invoice">
                                    <table class="table table-striped" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th width="5%">{{__('admin.ID')}}</th>
                                                <th width="10%">{{__('admin.Family Member')}}</th>
                                                <th width="10%">{{__('admin.Family Head')}}</th>
                                                <th width="10%">{{__('admin.Category Name')}}</th>
                                                <th width="10%">{{__('admin.Amount')}}</th>
                                                <th width="10%">{{__('admin.Description')}}</th>
                                                <th width="10%">{{__('admin.Expense Date')}}</th>
                                                <th width="10%">{{__('admin.Payment Method')}}</th>
                                                <th width="10%">{{__('admin.Action')}}</th>
                                            </tr>
                                            <tbody>
                                                @forelse($memberExpenses as $memberExpense)
                                                    <tr>
                                                        <td>{{ $memberExpense->expense_id }}</td>
                                                        <td>{{ $memberExpense->member?->user_name }}</td>
                                                        <td>{{ $memberExpense->head?->user_name }}</td>
                                                        <td>{{ $memberExpense->category?->category_name }}</td>
                                                        <td>{{ $memberExpense->amount }}</td>
                                                        <td>{{ $memberExpense->description }}</td>
                                                        <td>{{ $memberExpense->expense_date }}</td>
                                                        <td>{{ $memberExpense->payment_method }}</td>
                                                        <td>
                                                             <a href="{{ route('admin.member_expenses.edit',$memberExpense->expense_id) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit" aria-hidden="true"></i></a>
                                                            <a href="javascript:;" data-toggle="modal" data-target="#deleteModal" class="btn btn-danger btn-sm" onclick="deleteData({{ $memberExpense->expense_id}})">
                                                                <i class="fa fa-trash" aria-hidden="true"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                               
                                                @if($memberExpenses->isEmpty())
                                                    <tr>
                                                        <td colspan="3" class="text-center">No Head Expense found</td>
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
    <script>
        function deleteData(expense_id){
            $("#deleteForm").attr("action",'{{ url("admin/member-expenses/") }}'+"/"+expense_id)
        }
    </script>
@endsection
