@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Edit Head Expense')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Edit Head Expense')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
                    <div class="breadcrumb-item">{{__('admin.Total Expense')}}</div>
                    <div class="breadcrumb-item">{{__('admin.Edit Head Expense')}}</div>
                </div>
            </div>
            <div class="section-body">
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive table-invoice">
                                    <form action="{{ route('admin.head_expenses.update', $expense->expense_id) }}" method="POST">
                                        @csrf
                                        <div class="form-group">
                                            <label>Category</label>
                                            <select name="category_id" class="form-control" required>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->category_id }}" {{ $expense->category_id == $cat->category_id ? 'selected' : '' }}>
                                                        {{ $cat->category_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Amount</label>
                                            <input type="number" name="amount" value="{{ $expense->amount }}" class="form-control" required>
                                        </div>

                                        <div class="form-group">
                                            <label>Description</label>
                                            <textarea name="description" class="form-control">{{ $expense->description }}</textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>Expense Date</label>
                                            <input type="date" name="expense_date" value="{{ $expense->expense_date }}" class="form-control" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Payment Method</label>
                                            <input type="text" name="payment_method" value="{{ $expense->payment_method }}" class="form-control">
                                        </div>
                                        <button type="submit" class="btn btn-primary">Update</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
