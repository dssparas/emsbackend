@extends('admin.master_layout')
@section('title')
    <title>{{ __('admin.Email Template') }}</title>
@endsection
@section('admin-content')
<div class="main-content">
    <section class="section">
        <div class="section-header">
            <h1>{{ __('admin.Edit Email Template') }}</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active">
                    <a href="{{ route('admin.dashboard') }}">{{ __('admin.Dashboard') }}</a>
                </div>
                <div class="breadcrumb-item active">
                    <a href="{{ route('admin.email-template') }}">{{ __('admin.Email Template') }}</a>
                </div>
                <div class="breadcrumb-item">{{ __('admin.Edit Email Template') }}</div>
            </div>
        </div>
        <div class="section-body mb-3">
            <a href="{{ route('admin.email-template') }}" class="btn btn-primary">
                <i class="fas fa-list"></i> {{ __('admin.Email Template') }}
            </a>
        </div>
        @if(!empty($availableVariables))
        <div class="row mb-4">
            <div class="col">
                <div class="card">
                    <div class="card-body">
                        <h5>{{ __('admin.Available Variables') }}</h5>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('admin.Variable') }}</th>
                                    <th>{{ __('admin.Meaning') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($availableVariables as $variable => $meaning)
                                <tr>
                                    <td>{{ $variable }}</td>
                                    <td>{{ $meaning }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif
        <div class="row">
            <div class="col">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('admin.update-email-template', $template->id) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <label>{{ __('admin.Subject') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="subject" value="{{ $template->subject }}">
                            </div>
                            <div class="form-group">
                                <label>{{ __('admin.Description') }} <span class="text-danger">*</span></label>
                                <textarea name="description" class="form-control summernote" cols="30" rows="10">{{ $template->description }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-success">{{ __('admin.Update') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
