@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Family Head Members')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>Members of {{ $head->user_name }}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active">
                        <a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a>
                    </div>
                    <div class="breadcrumb-item">{{__('admin.Family Head')}}</div>
                    <div class="breadcrumb-item">{{__('admin.Family Head Members')}}</div>
                </div>
            </div>
            <div class="section-body">
                <a href="{{ route('admin.family-heads.index') }}" class="btn btn-primary">
                    <i class="fas fa-list"></i> {{__('admin.Family Head')}}
                </a>
                <div class="row mt-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive table-invoice">
                                    <table class="table table-striped" id="dataTable">
                                        <thead>
                                            <tr>
                                                <th width="5%">{{__('admin.User ID')}}</th>
                                                <th width="10%">{{__('admin.User Name')}}</th>
                                                <th width="10%">{{__('admin.Email')}}</th>
                                                <th width="10%">{{__('admin.Mobile')}}</th>
                                            </tr>
                                            <tbody>
                                                @foreach($members as $member)
                                                    <tr>
                                                        <td>{{ $member->user_id }}</td>
                                                        <td>{{ $member->user_name }}</td>
                                                        <td>{{ $member->email }}</td>
                                                        <td>{{ $member->mobile }}</td>
                                                    </tr>
                                                @endforeach
                                                @if($members->isEmpty())
                                                    <tr>
                                                        <td colspan="3" class="text-center">No Family Head Members found</td>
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
