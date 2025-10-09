@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Roles')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
              <div class="section-header">
            <h1>{{__('admin.Roles')}}</h1>
            <div class="section-header-breadcrumb">
              <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
              <div class="breadcrumb-item">{{__('admin.Roles')}}</div>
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
                                        <th width="5%">{{__('admin.SN')}}</th>
                                        <th width="10%">{{__('admin.Roles Name')}}</th>
                                        <th width="10%">{{__('admin.Status')}}</th>
                                    </tr>
                                    <tbody>
                                        @foreach($roles as $index => $role)
                                        <tr>
                                            <td>{{ $index+1 }}</td>
                                            <td>{{ $role->role_name }}</td>
                                            <td>
                                                <input class="status_toggle"
                                                    type="checkbox"
                                                    data-id="{{ $role->role_id }}"
                                                    {{ $role->is_active == 1 ? 'checked' : '' }}
                                                    data-toggle="toggle"
                                                    data-on="{{__('admin.Active')}}"
                                                    data-off="{{__('admin.Inactive')}}"
                                                    data-onstyle="success"
                                                    data-offstyle="danger">
                                            </td>
                                        </tr>
                                        @endforeach

                                        @if($roles->isEmpty())
                                            <tr>
                                                <td colspan="3" class="text-center">No roles found</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <script>
        $(document).on('change', '.status_toggle', function(){
            const roleId = $(this).data('id');
            const status = $(this).prop('checked') ? 1 : 0;

            $.ajax({
                type: "PUT",
                url: "{{ url('/admin/roles/status-update/') }}/" + roleId,
                data: {
                    _token: '{{ csrf_token() }}',
                    status: status
                },
                success: function(response){
                    toastr.success(response.success);
                },
                error: function(err){
                    console.log(err.responseJSON);
                    toastr.error('Something went wrong');
                }
            });
        });
    </script>

@endsection
