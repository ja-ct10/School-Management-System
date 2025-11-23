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
                                <i class = "fas fa-plus"></i> New Staff
                            </button>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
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
                        <h4 class="modal-title" style="color: white;">New Staff Details</h4>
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
                                            <h3 class="card-title text-bold"><i class="fas fa-user"></i> Personal Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputFamilyName">Last Name</label>
                                                <input type="text" class="form-control required" name="last_name"
                                                    id="inputFamilyName" placeholder="Enter Last Name">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputFirstName">First Name</label>
                                                <input type="text" class="form-control required" name="first_name"
                                                    id="inputFirstName" placeholder="Enter First Name">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputMiddleName">Middle Name</label>
                                                <input type="text" class="form-control" name="middle_name" id="inputMiddleName"
                                                    placeholder="Enter Middle Name">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-md-6">
                                    <div class="card card-success card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-id-card"></i> Account Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputEmail">Email</label>
                                                <input type="email" class="form-control required" name="email" id="inputEmail"
                                                    placeholder="Enter Email">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputStatus">Status</label>
                                                <select name="is_active" id="inputStatus" class="form-control required status-select" data-default="1">
                                                    <option value="1">Active</option>
                                                    <option value="0">Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Staff</button>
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
    <script src="{{ mix('js/client-admin/staff.js') }}"></script>
    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>

@stop
