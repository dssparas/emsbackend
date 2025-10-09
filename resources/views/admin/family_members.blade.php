@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Family Member')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{__('admin.Family Member')}}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active">
                        <a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a>
                    </div>
                    <div class="breadcrumb-item">{{__('admin.Family Member')}}</div>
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
                                                <th width="5%">{{__('admin.User ID')}}</th>
                                                <th width="10%">{{__('admin.User Name')}}</th>
                                                <th width="10%">{{__('admin.Email')}}</th>
                                                <th width="10%">{{__('admin.Mobile')}}</th>
                                            </tr>
                                            <tbody>
                                                @foreach($familyMembers as $member)
                                                    <tr>
                                                        <td>{{ $member->user_id }}</td>
                                                        <td>{{ $member->user_name }}</td>
                                                        <td>{{ $member->email }}</td>
                                                        <td>{{ $member->mobile }}</td>
                                                    </tr>
                                                @endforeach
                                                @if($familyMembers->isEmpty())
                                                    <tr>
                                                        <td colspan="3" class="text-center">No Family Member found</td>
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