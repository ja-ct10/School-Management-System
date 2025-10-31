@extends('adminlte::page')

@section('title', $title)

@section('content_header')
    <!-- <h1> -->
@stop

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">{{ $card_title }}</h3>
                            <button type="button" class="btn btn-primary float-right" id="modal-btn-new">
                                New
                            </button>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <div class="form-group row mb-2">
                                @include('customs.fltr_grade_level')
                                @include('customs.fltr_school_year')
                            </div>

                            <div class="table-responsive">
                                <table id="tblMain" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            @foreach ($ths as $th)
                                                <th>{{ $th }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="{{ count($ths) }}">Waiting for connection...</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            @foreach ($ths as $th)
                                                <th>{{ $th }}</th>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </div>
        <!-- /.container-fluid -->

        <div class="modal fade" id="modal-new">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <!-- form start -->
                    <form id="formNew" class="modern-form">
                        <div class="modal-body">
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="payment_from"
                                            id="inputFromStudent" value="student" checked>
                                        <label class="form-check-label" for="inputFromStudent">Student</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="payment_from"
                                            id="inputFromParent" value="parent" disabled>
                                        <label class="form-check-label" for="inputFromParent">Parent</label>
                                    </div>
                                </div>

                                <div class="form-group col-md-8 row">
                                    <div class="form-group col-md-8" id="div-from-list"></div>
                                    <div class="form-group col-md-4">
                                        <select id="selectSchoolYear" class="form-control status-select">
                                            {{-- <option value="">All School Year</option> --}}
                                            @foreach ($school_years as $school_year)
                                                <option value="{{ $school_year->_uuid }}"
                                                    {{ $school_year->default ? 'selected' : '' }}>
                                                    {{ $school_year->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                </div>
                                <div class="form-group col-md-12" id="div-student-fees"></div>

                            </div>
                            <div class="row" id="new-enrollee"></div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="saveChanges">Save changes</button>
                        </div>
                    </form>
                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>
        <!-- /.modal -->

        <div class="modal fade" id="modal-payment-histories">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <!-- form start -->
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table id="tblHistory" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Fee Name</th>
                                        <th>Amount Paid</th>
                                        <th>Mode Of Payment</th>
                                        <th>Date</th>
                                        <th>Received By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>Fee Name</th>
                                        <th>Amount Paid</th>
                                        <th>Mode Of Payment</th>
                                        <th>Date</th>
                                        <th>Received By</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>
        <!-- /.modal -->

    </section>
    <!-- /.content -->
@stop

@section('css')
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop

@section('js')
    <script>
        const grade_levels = @json($grade_levels);
    </script>


    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/payments.js') }}"></script>
@stop
