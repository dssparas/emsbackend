@extends('admin.master_layout')
@section('title')
    <title>{{__('admin.Email Template Configuration')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Email Template Configuration')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a
                            href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
                    <div class="breadcrumb-item">{{__('admin.Email Template Configuration')}}</div>
                </div>
            </div>
            <div class="section-body">
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive table-invoice">
                                    @if(session('success'))
                                        <div class="alert alert-success">{{ session('success') }}</div>
                                    @endif
                                    <form action="{{ route('admin.email-template-config.update') }}" method="POST">
                                        @csrf
                                        <div class="form-group mt-2">
                                            <label for="user_invitation">User Invitation Template</label>
                                            <select name="user_invitation" id="user_invitation" class="form-control">
                                                <option value="">-- Select Template --</option>
                                                @foreach($templates as $template)
                                                    <option value="{{ $template->name }}" {{ (isset($configs['user_invitation']) && $configs['user_invitation'] == $template->name) ? 'selected' : '' }}>
                                                        {{ $template->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group mt-3">
                                            <label for="user_verify">User Verify Template</label>
                                            <select name="user_verify" id="user_verify" class="form-control">
                                                <option value="">-- Select Template --</option>
                                                @foreach($templates as $template)
                                                    <option value="{{ $template->name }}" {{ (isset($configs['user_verify']) && $configs['user_verify'] == $template->name) ? 'selected' : '' }}>
                                                        {{ $template->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-success">{{__('admin.Update')}}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        </section>
    </div>
@endsection
