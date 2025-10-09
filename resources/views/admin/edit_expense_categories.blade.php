@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Edit Expense Category')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
              <div class="section-header">
            <h1>{{__('admin.Edit Expense Category')}}</h1>
            <div class="section-header-breadcrumb">
              <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
              <div class="breadcrumb-item">{{__('admin.Manage Categories')}}</div>
              <div class="breadcrumb-item">{{__('admin.Edit Expense Category')}}</div>
            </div>
          </div>
             <div class="section-body">
                <a href="{{ route('admin.expense-categories.index') }}" class="btn btn-primary"><i class="fas fa-list"></i> {{__('admin.Manage Categories')}}</a>
                <div class="row mt-4">
                    <div class="col">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{ route('admin.expense-categories.update',$category->category_id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="form-group col-12">
                                        <label>{{__('admin.Category Name')}} <span class="text-danger">*</span></label>
                                        <input type="text" id="category_name" class="form-control"  name="category_name"  value="{{ $category->category_name }}">
                                    </div>
                                    <div class="form-group col-12">
                                        <label>{{__('admin.Status')}} <span class="text-danger">*</span></label>
                                        <select name="status" class="form-control">
                                            <option {{ $category->is_active == 1 ? 'selected' : '' }} value="1">{{__('admin.Active')}}</option>
                                            <option {{ $category->is_active == 0 ? 'selected' : '' }} value="0">{{__('admin.Inactive')}}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <button class="btn btn-primary">{{__('admin.Save')}}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

@endsection
 