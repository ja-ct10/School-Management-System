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
                        <h3 class="card-title">{{$card_title}}</h3>
                        <button type="button" class="btn btn-primary float-right" id="modal-btn-new">
                            New
                        </button>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="tblMain" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        @foreach ($ths as $th)
                                        <th>{{$th}}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="{{count($ths)}}">Waiting for connection...</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        @foreach ($ths as $th)
                                        <th>{{$th}}</th>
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
                <form id="formNew">
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="inputUsername">Username</label>
                                <input type="text" class="form-control required" name="username" id="inputUsername" placeholder="Enter Username">
                                <input type="hidden" name="id" value="">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="inputEmail">Active Email</label>
                                <input type="email" class="form-control required" name="email" id="inputEmail" placeholder="Enter Active Email Address">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="inputLastName">Last Name</label>
                                <input type="text" class="form-control required" name="last_name" id="inputLastName" placeholder="Enter Last Name">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="inputFirstName">First Name</label>
                                <input type="text" class="form-control required" name="first_name" id="inputFirstName" placeholder="Enter First Name">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="inputMiddleName">Middle Name</label>
                                <input type="text" class="form-control" name="middle_name" id="inputMiddleName" placeholder="Enter Middle Name">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="inputTelNo">Tel No.</label>
                                <input type="text" class="form-control" name="tel_no" id="inputTelNo" placeholder="Enter Tel">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="inputCPNo">CP No.</label>
                                <input type="text" class="form-control" name="cp_no" id="inputCPNo" placeholder="Enter Cellphone">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="inputMarriageDate">Marriage Date</label>
                                <input type="date" class="form-control" name="marriage_at" id="inputMarriageDate">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="textareaMarriagePlace">Marriage Place</label>
                                <textarea name="place_of_marriage" id="textareaMarriagePlace" class="form-control" cols="30" rows="2"></textarea>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="inputOccupation">Occupation</label>
                                <input type="text" class="form-control" name="occupation" id="inputOccupation" placeholder="Enter Occupation">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="selectStatus">Status</label>
                                <select name="is_active" id="selectStatus" class="form-control required status-select" data-default="1">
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
<script> const access = {{ $access }}; </script>

<script src="/js/admin_custom.js?<?= env("JS_VERSION") ?>"></script>

<script src="/js/parents.js?<?= env("JS_VERSION") ?>"></script>
@stop
