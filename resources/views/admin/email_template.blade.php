@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Email Template')}}</title>
@endsection
@section('admin-content')
<div class="main-content">
  <section class="section">
    <div class="section-header">
      <h1>{{__('admin.Email Template')}}</h1>
      <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
        <div class="breadcrumb-item">{{__('admin.Email Template')}}</div>
      </div>
    </div>
    <div class="section-body">
      <div class="row mt-4">
        <div class="col">
          <a href="{{ route('admin.create-email-template') }}" class="btn btn-primary mb-3">
            <i class="fas fa-plus"></i> {{ __('admin.Add New Email Template') }}
          </a>
          <div class="card">
            <div class="card-body">
              <div class="table-responsive table-invoice">
                <table class="table table-striped" id="dataTable">
                  <thead>
                    <tr>
                      <th>{{__('admin.SN')}}</th>
                      <th>{{__('admin.Email Template')}}</th>
                      <th>{{__('admin.Subject')}}</th>
                      <th>{{__('admin.Action')}}</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($templates as $index => $item)
                    <tr>
                      <td>{{ ++$index }}</td>
                      <td>{{ ucfirst($item->name) }}</td>
                      <td>{{ $item->subject }}</td>
                      <td>
                        <a href="{{ route('admin.edit-email-template', $item->id) }}" class="btn btn-success btn-sm">
                          <i class="fas fa-edit"></i>
                        </a>
                        <a href="{{ route('admin.email-template-preview', $item->id) }}" class="btn btn-success btn-sm" target="_blank">
                          <i class="fas fa-eye"></i> Preview
                        </a>
                      </td>
                    </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
  </section>
</div>
@endsection