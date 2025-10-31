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
                            @include('customs.fltr_grade_level')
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
                                <div class="form-group col-4">
                                    <label for="selectGradeLevel">Grade Level</label>
                                    <select name="grade_level" id="selectGradeLevel"
                                        class="form-control required status-select">
                                        <option disabled selected value="">Select Grade Level</option>
                                        @foreach ($grade_levels as $grade_level_key => $grade_level_val)
                                            <option value="{{ $grade_level_key }}">{{ $grade_level_val }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="id" value="">
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="inputName">Name</label>
                                    <input type="text" class="form-control required" name="name" id="inputName"
                                        placeholder="Enter Name">
                                </div>
                                <div class="form-group col-md-4">
                                    <label for="inputAmount">Amount</label>
                                    <input type="text" class="form-control required format-money" name="amount"
                                        id="inputAmount" placeholder="#####">
                                </div>

                                <div class="form-group col-md-12">
                                    <h4>Fullpayment Details</h4>
                                </div>
                                <div class="form-group col-4">
                                    <label for="inputDiscountType">Discount Type</label>
                                    <br>
                                    <label> <input type="radio" name="discount_type" data-default="percentage" checked>
                                        Percentage </label>
                                    <label> <input type="radio" name="discount_type" data-default="value"> Amount </label>
                                </div>
                                <div class="form-group col-4">
                                    <label for="inputFullPaymentDiscount">Full Payment Discount</label>
                                    <input type="text" class="form-control format-money" name="discount_value"
                                        id="inputFullPaymentDiscount" placeholder="#####" data-default="10">
                                </div>
                                <div class="form-group col-4">
                                    <label for="inputAmountAfterDiscount">Amount After Discount</label>
                                    <input type="text" class="form-control" id="inputAmountAfterDiscount"
                                        placeholder="#####" readonly>
                                </div>

                                <div class="form-group col-md-12">
                                    <h4>Installment Details <input type="checkbox" name="is_installment" checked></h4>
                                </div>
                                @foreach ($downpayments as $downpayment)
                                    <div class="form-group col-md-5 form-installments">
                                        <label for="inputDownpayment">Downpayment</label>
                                        <!-- IMPORTANT!!! installment_ids should be the first name in this sequence -->
                                        <input type="hidden" name="installment_ids[]" value="">
                                        <input type="text" class="form-control required format-money"
                                            name="downpayments[]" data-default="{{ $downpayment }}"
                                            data-key="dps__{{ $downpayment }}" placeholder="#####">
                                    </div>
                                    <div class="form-group col-md-5 form-installments">
                                        <label for="inputMonthlyDue">Monthly Due</label>
                                        <input type="text" class="form-control required format-money" name="monthlies[]"
                                            data-key="monthlies__{{ $downpayment }}" placeholder="#####">
                                    </div>
                                    <div class="form-group col-md-2 form-installments">
                                        <label for="inputMonths">No. of Months</label>
                                        <input type="text" class="form-control required" name="months[]"
                                            data-default="9" data-key="months__{{ $downpayment }}" readonly>
                                    </div>
                                @endforeach
                                <div class="form-group col-md-4">
                                    <label for="selectStatus">Status</label>
                                    <select name="is_active" id="selectStatus"
                                        class="form-control required status-select" data-default="1">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                </div>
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
        const grade_levels = @json($grade_levels);
    </script>

    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/fees.js') }}"></script>
@stop
