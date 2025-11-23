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
                                <i class = "fas fa-plus"></i> New Fee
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
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title" style="color: white;">New Fee Details</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <!-- form start -->
                    <form id="formNew" class="modern-form">
                        <div class="modal-body">
                            <input type="hidden" name="id" id="id">
                            <div class="row">
                                <!-- Left Column -->
                                <div class="col-md-6">
                                    <div class="card card-primary card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-dollar-sign"></i> Fee Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="selectGradeLevel">Grade Level</label>
                                                <select name="grade_level" id="selectGradeLevel"
                                                    class="form-control required status-select">
                                                    <option disabled selected value="">Select Grade Level</option>
                                                    @foreach ($grade_levels as $grade_level_key => $grade_level_val)
                                                        <option value="{{ $grade_level_key }}">{{ $grade_level_val }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputName">Name</label>
                                                <input type="text" class="form-control required" name="name" id="inputName"
                                                    placeholder="Enter Name">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputAmount">Amount</label>
                                                <input type="text" class="form-control required format-money" name="amount"
                                                    id="inputAmount" placeholder="#####">
                                            </div>
                                            <div class="form-group">
                                                <label for="selectStatus">Status</label>
                                                <select name="is_active" id="selectStatus"
                                                    class="form-control required status-select" data-default="1">
                                                    <option value="1">Active</option>
                                                    <option value="0">Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-md-6">
                                    <div class="card card-success card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-credit-card"></i> Payment Details</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputDiscountType">Discount Type</label>
                                                <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                                    <label class="btn btn-outline-primary active" >
                                                        <input type="radio" name="discount_type" id="discountPercentage" data-default="percentage" checked autocomplete="off" > Percentage
                                                    </label>
                                                    <label class="btn btn-outline-primary" >
                                                        <input type="radio" name="discount_type" id="discountAmount" data-default="value" autocomplete="off"> Amount
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputFullPaymentDiscount">Full Payment Discount</label>
                                                <input type="text" class="form-control format-money" name="discount_value"
                                                    id="inputFullPaymentDiscount" placeholder="#####" data-default="10">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputAmountAfterDiscount">Amount After Discount</label>
                                                <input type="text" class="form-control" id="inputAmountAfterDiscount"
                                                    placeholder="#####" readonly>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputInstallmentDetails">Installment Details</label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_installment" id="enableInstallments" checked>
                                                    <label class="form-check-label" for="enableInstallments">
                                                        Enable Installments
                                                    </label>
                                                </div>
                                            </div>
                                            <div id="installment-card" class="mt-3">
                                                @foreach ($downpayments as $downpayment)
                                                    <div class="form-group">
                                                        <label for="inputDownpayment">Downpayment</label>
                                                        <!-- IMPORTANT!!! installment_ids should be the first name in this sequence -->
                                                        <input type="hidden" name="installment_ids[]" value="">
                                                        <input type="text" class="form-control required format-money"
                                                            name="downpayments[]" data-default="{{ $downpayment }}"
                                                            data-key="dps__{{ $downpayment }}" placeholder="#####">
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="inputMonthlyDue">Monthly Due</label>
                                                        <input type="text" class="form-control required format-money" name="monthlies[]"
                                                            data-key="monthlies__{{ $downpayment }}" placeholder="#####">
                                                    </div>
                                                    <div class="form-group">
                                                        <label for="inputMonths">No. of Months</label>
                                                        <input type="text" class="form-control required" name="months[]"
                                                            data-default="9" data-key="months__{{ $downpayment }}" readonly>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Fee</button>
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
    <style>
        .btn-group-toggle .btn.active {
            color: white !important;
            background-color: #007bff !important;
            border-color: #007bff !important;
        }
    </style>
@stop

@section('js')
    <script>
        const grade_levels = @json($grade_levels);
    </script>

    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/fees.js') }}"></script>
@stop
