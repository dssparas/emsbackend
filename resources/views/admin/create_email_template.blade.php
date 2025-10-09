@extends('admin.master_layout')
@section('title')
    <title>{{__('admin.Email Template')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Add New Email Template')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active">
                        <a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a>
                    </div>
                    <div class="breadcrumb-item active">
                        <a href="{{ route('admin.email-template') }}">{{__('admin.Email Template')}}</a>
                    </div>
                    <div class="breadcrumb-item">{{__('admin.Add New Email Template')}}</div>
                </div>
            </div>
            <div class="section-body">
                <a href="{{ route('admin.email-template') }}" class="btn btn-primary">
                    <i class="fas fa-list"></i> {{__('admin.Email Template')}}
                </a>
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <form action="{{ route('admin.store-email-template') }}" method="POST">
                                    @csrf
                                    <div class="form-group">
                                        <label for="">{{__('admin.Template Name')}} 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="">{{__('admin.Subject')}} <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="subject" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="">{{__('admin.Description')}} <span class="text-danger">*</span></label>
                                        <textarea name="description" cols="30" rows="10" class="form-control summernote"></textarea>
                                    </div>
                                    <button class="btn btn-success" type="submit">{{__('admin.Save')}}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
