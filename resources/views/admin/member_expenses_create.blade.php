@extends('admin.master_layout')
@section('title')
<title>Add Member Expense</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>Add Member Expense</h1>
            </div>
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.member_expenses.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="head_user_id" value="{{ $headId }}">

                        <div class="form-group">
                            <label>Select Member</label>
                            <select name="member_user_id" class="form-control" required>
                                <option value="">Choose Member</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->user_id }}">{{ $member->user_name }}</option>
                                @endforeach
                            </select>
                            @error('member_user_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->category_id }}">{{ $cat->category_name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" name="amount" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Expense Date</label>
                            <input type="date" name="expense_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Payment Method</label>
                            <input type="text" name="payment_method" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary">Save</button>
                        <a href="{{ route('admin.member_expenses.index', $headId) }}" class="btn btn-secondary">Back</a>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection
