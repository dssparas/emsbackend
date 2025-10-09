@extends('admin.master_layout')
@section('title')
<title>{{__('admin.Dashboard')}}</title>
@endsection
@section('admin-content')
<!-- Main Content -->
<div class="main-content">
    <section class="section">
        <div class="section-header">
            <h1>{{__('admin.Dashbaord')}}</h1>
        </div>

        <h2 class="d-title">{{__('admin.Expense')}}</h2>
        <div class="row">
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-success">
                        <i class="fab fa-get-pocket"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{__('admin.Today Expense')}}</h4>
                        </div>
                        <div class="card-body">
                            {{ $today_expense }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-success">
                        <i class="fab fa-get-pocket"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{__('admin.This Month Expense')}}</h4>
                        </div>
                        <div class="card-body">
                            {{ $month_expense }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-success">
                        <i class="fab fa-get-pocket"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{__('admin.This Year Expense')}}</h4>
                        </div>
                        <div class="card-body">
                            {{ $year_expense }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6 col-sm-6 col-12">
                <div class="card card-statistic-1">
                    <div class="card-icon bg-success">
                        <i class="fab fa-get-pocket"></i>
                    </div>
                    <div class="card-wrap">
                        <div class="card-header">
                            <h4>{{__('admin.Total Expense')}}</h4>
                        </div>
                        <div class="card-body">
                            {{ $total_expense }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
</div>

</section>
</div>

<!-- Modal -->
<script>
function deleteData(id) {
    $("#deleteForm").attr("action", '{{ url("admin/delete-order/") }}' + "/" + id)
}
</script>
@endsection