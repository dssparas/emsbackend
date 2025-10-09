@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Family Head')}}</title>
@endsection
@section('admin-content')
<div class="main-content">
    <section class="section">
        <div class="section-header">
            <h1>{{__('admin.Family Head')}}</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active"><a
                        href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
                <div class="breadcrumb-item">{{__('admin.Family Head')}}</div>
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
                                            <th width="10%">{{__('admin.Action')}}</th>
                                        </tr>
                                    <tbody>
                                        @foreach($familyHeads as $head)
                                        <tr class="clickable-row">
                                            <td>{{ $head->user_id }}</td>
                                            <td>{{ $head->user_name }}</td>
                                            <td>{{ $head->email }}</td>
                                            <td>{{ $head->mobile }}</td>
                                            <td>
                                                <a href="{{ route('admin.family_heads_members', ['id' => $head->user_id]) }}"
                                                    class="btn btn-primary btn-sm">{{__('admin.View Members')}}</a>
                                            </td>
                                        </tr>
                                        @endforeach

                                        @if($familyHeads->isEmpty())
                                        <tr>
                                            <td colspan="3" class="text-center">No Family Head found</td>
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