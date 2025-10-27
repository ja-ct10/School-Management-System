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
                                    <label for="selectStudent">Student</label>
                                    <select name="student_id" id="selectStudent"
                                        class="form-control required select2-single status-select">
                                        <option disabled selected value="">Select Student</option>
                                        @foreach ($students as $student)
                                            <option value="{{ $student->_uuid }}"> {{ strtoupper($student->name) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" class="form-control" value="" readonly name="id"
                                        id="id">
                                </div>
                                <div class="form-group col-md-2">
                                    <label for="selectGradeLevel">Grade Level</label>
                                    <select name="grade_level" id="selectGradeLevel" class="form-control required status-select"
                                        data-default="{{ $default_school_year }}">
                                        <option disabled selected value="">Grade Level</option>
                                        @foreach ($grade_levels as $key => $grade_level)
                                            <option value="{{ $key }}"> {{ strtoupper($grade_level) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label for="selectSchoolYear">School Year</label>
                                    <select name="school_year_id" id="selectSchoolYear" class="form-control required status-select"
                                        data-default="{{ $default_school_year }}">
                                        <option disabled selected value="">School Year</option>
                                        @foreach ($school_years as $school_year)
                                            <option value="{{ $school_year->_uuid }}">
                                                {{ strtoupper($school_year->name) }} </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col-md-2">
                                    <label for="selectNewEnrollee">New Enrollee</label>
                                    <select name="is_new" id="selectNewEnrollee" class="form-control required status-select"
                                        data-default="0">
                                        <option value="0"> No </option>
                                        <option value="1"> Yes </option>
                                    </select>
                                </div>
                            </div>
                            <div class="row" id="new-enrollee">
                            </div>
                            {{-- <h3>Fees</h3> --}}
                            <div class="row container">
                                <div class="form-group col-md-3">
                                    <label for="">Fees</label>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="">Amount <span class="text-danger">*</span></label>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="">Due Date <span class="text-danger">*</span></label>
                                </div>
                                <div class="form-group col-md-1">
                                    <label for="">Include</label>
                                </div>
                            </div>
                            <div class="row container" id="fees">
                                <div class="row col-12">
                                    <div class="form-group col-md-3">
                                        <label for="selectTuitionFee">Tuition Fee</label>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <input type="text" class="form-control" name="tuition_fee_amount"
                                            id="tuition_fee_amount" value="0">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-3">
                                    <label for="selectMOP">Mode Of Payment(TF)</label>
                                    <select id="selectMOP" name="selectMOP" class="form-control required status-select">
                                        <option disabled selected value="">Select Mode of Payment</option>
                                        <option value="0">Full Payment</option>
                                        <option value="1">Installment (terms)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row" id="calculations">
                            </div>
                            <div class="row" hidden>
                                <div class="form-group col-md-4">
                                    <label for="">Initial Payment</label>
                                    <input type="text" class="form-control" value="0" readonly
                                        name="initial_payment" id="initial_payment">
                                    <input type="hidden" class="form-control" value="0" name="final_total"
                                        id="final_total">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <label for="selectStatus">Status</label>
                                    <select name="is_active" id="selectStatus" class="form-control required status-select"
                                        data-default="1">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <label for="">Notes</label>
                                    <textarea class="form-control" rows="3" name="notes" id="notes"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary">Save changes</button>
                            </div>
                    </form>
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
        const access = {{ $access }};
        const grade_levels = @json($grade_levels);
    </script>

    <script src="/js/admin_custom.js?<?= env('JS_VERSION') ?>"></script>

    <script src="/js/enrollments.js?<?= env('JS_VERSION') ?>"></script>
@stop