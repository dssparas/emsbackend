@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Manage Categories')}}</title>
@endsection
@section('admin-content')
    <div class="main-content">
        <section class="section">
              <div class="section-header">
            <h1>{{__('admin.Manage Categories')}}</h1>
            <div class="section-header-breadcrumb">
              <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{__('admin.Dashboard')}}</a></div>
              <div class="breadcrumb-item">{{__('admin.Manage Categories')}}</div>
            </div>
          </div>
             <div class="section-body">
                <a href="{{ route('admin.expense-categories.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> 
                    {{__('admin.Add New')}}
                </a>
                <div class="row mt-4">
                    <div class="col">
                    <div class="card">
                        <div class="card-body">
                        <div class="table-responsive table-invoice">
                            <table class="table table-striped" id="dataTable">
                                <thead>
                                    <tr>
                                        <th width="5%">{{__('admin.ID')}}</th>
                                        <th width="10%">{{__('admin.Categories Name')}}</th>
                                        <th width="10%">{{__('admin.Status')}}</th>
                                        <th width="10%">{{__('admin.Action')}}</th>
                                    </tr>
                                    <tbody>
                                        @foreach ($categories as $category)
                                            <tr>
                                                <td>{{ $category->category_id }}</td>
                                                <td>{{ $category->category_name }}</td>
                                                <td>
                                                    <input class="status_toggle"
                                                        type="checkbox"
                                                        data-id="{{ $category->category_id }}"
                                                        {{ $category->is_active == 1 ? 'checked' : '' }}
                                                        data-toggle="toggle"
                                                        data-on="{{__('admin.Active')}}"
                                                        data-off="{{__('admin.Inactive')}}"
                                                        data-onstyle="success"
                                                        data-offstyle="danger">
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.expense-categories.edit',$category->category_id) }}" class="btn btn-primary btn-sm"><i class="fa fa-edit" aria-hidden="true"></i></a>
                                                    <a href="javascript:;" data-toggle="modal" data-target="#deleteModal" class="btn btn-danger btn-sm" onclick="deleteData({{ $category->category_id}})"><i class="fa fa-trash" aria-hidden="true"></i></a>
                                                </td>
                                            </tr>
                                        @endforeach
                                        @if($categories->isEmpty())
                                            <tr>
                                                <td colspan="3" class="text-center">No Manage Categories found</td>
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
        function deleteData(category_id){
            $("#deleteForm").attr("action",'{{ url("admin/expense-categories/") }}'+"/"+category_id)
        }
        $(document).on('change', '.status_toggle', function(){
            const categoryId = $(this).data('id');
            const status = $(this).prop('checked') ? 1 : 0;

            $.ajax({
                type: "PUT",
                url: "{{ url('/admin/categories/status-update/') }}/" + categoryId,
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
