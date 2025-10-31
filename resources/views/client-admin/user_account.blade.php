@extends('adminlte::page')

@section('title', 'User Account')

@section('content_header')
    <img src="/images/bundypro-black-png.png" alt="BundyPro" style="height: 50px;">
@stop

@section('content')
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <form id="updateProfile">
                            <div class="card-header">
                                <h3 class="card-title">User Details</h3>
                            </div>

                            <!-- /.card-header -->
                            <div class="card-body">
                                <div class="row">
                                    <div class="form-group col-md-12">
                                        <label for="inputName">Name</label>
                                        <input type="text" class="form-control required" name="name" id="inputName"
                                            placeholder="Enter Name" value="{{ $user_details->name }}" readonly>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="inputUsername">Username</label>
                                        <input type="text" class="form-control required" name="username"
                                            id="inputUsername" placeholder="Enter Username"
                                            value="{{ $user_details->username }}">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="inputEmail">Email</label>
                                        <input type="email" class="form-control required" name="email" id="inputEmail"
                                            placeholder="Enter Email" value="{{ $user_details->email }}">
                                    </div>
                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">Update Details</button>
                            </div>
                        </form>
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col -->
                <div class="col-md-4">
                    <div class="card">
                        <form id="updatePassword">
                            <div class="card-header">
                                <h3 class="card-title">Password</h3>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body">
                                <div class="row">
                                    <div class="form-group col-12">
                                        <label for="current_password">Old Password</label>
                                        <input type="password" class="form-control required" name="current_password"
                                            id="current_password" placeholder="Old Password" autocomplete="false">
                                    </div>
                                    <div class="form-group col-12">
                                        <label for="new_password">New Password</label>
                                        <input type="password" class="form-control required" name="new_password"
                                            id="new_password" placeholder="New Password" autocomplete="false">
                                    </div>
                                    <div class="form-group col-12">
                                        <label for="confirm_new_password">Confirm Password</label>
                                        <input type="password" class="form-control required" name="confirm_new_password"
                                            id="confirm_new_password" placeholder="Confirm Password" autocomplete="false">
                                    </div>
                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">Update Password</button>
                            </div>
                        </form>
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </div>
        <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
@stop

@section('css')
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop

@section('js')


    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/user_accounts.js') }}"></script>
@stop
