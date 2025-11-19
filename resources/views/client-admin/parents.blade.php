@extends('adminlte::page')

@section('title', $title)



@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">{{ $card_title }}</h3>
                            <button type="button" class="btn btn-primary btn-flat float-right" id="modal-btn-new">
                                <i class="fas fa-plus"></i> New Parent
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="tblMain" class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            @foreach ($ths as $th)
                                                <th>{{ $th }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="{{ count($ths) }}" class="text-center">Waiting for connection...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modal-new" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title" style="color: white;">New Parent Details</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formNew" class="modern-form" novalidate>
                        <div class="modal-body">
                            <input type="hidden" name="id" id="id">
                            <div class="row">
                                <!-- Left Column -->
                                <div class="col-md-6">
                                    <div class="card card-primary card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-user-circle"></i> Account
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputUsername">Username</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control required" name="username"
                                                        id="inputUsername" placeholder="Enter Username">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputEmail">Active Email</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i
                                                                class="fas fa-envelope"></i></span>
                                                    </div>
                                                    <input type="email" class="form-control required" name="email"
                                                        id="inputEmail" placeholder="Enter Active Email Address">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card card-info card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-phone-alt"></i> Contact
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="inputTelNo">Telephone No.</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"><i
                                                                        class="fas fa-phone"></i></span>
                                                            </div>
                                                            <input type="text" class="form-control" name="tel_no"
                                                                id="inputTelNo" placeholder="Enter Telephone Number">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="inputCPNo">Cellphone No.</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"><i
                                                                        class="fas fa-mobile-alt"></i></span>
                                                            </div>
                                                            <input type="text" class="form-control" name="cp_no"
                                                                id="inputCPNo" placeholder="Enter Cellphone Number">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card card-purple card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-briefcase"></i> Work
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputOccupation">Occupation</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text"><i
                                                                class="fas fa-briefcase"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" name="occupation"
                                                        id="inputOccupation" placeholder="Enter Occupation">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-md-6">
                                    <div class="card card-success card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-id-card"></i> Personal
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputFirstName">First Name</label>
                                                <input type="text" class="form-control required" name="first_name"
                                                    id="inputFirstName" placeholder="Enter First Name">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputMiddleName">Middle Name</label>
                                                <input type="text" class="form-control" name="middle_name"
                                                    id="inputMiddleName" placeholder="Enter Middle Name">
                                            </div>
                                            <div class="form-group">
                                                <label for="inputLastName">Last Name</label>
                                                <input type="text" class="form-control required" name="last_name"
                                                    id="inputLastName" placeholder="Enter Last Name">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card card-warning card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-ring"></i> Marriage
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="inputMarriageDate">Marriage Date</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text"><i
                                                                        class="fas fa-calendar-alt"></i></span>
                                                            </div>
                                                            <input type="date" class="form-control" name="marriage_at"
                                                                id="inputMarriageDate">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="textareaMarriagePlace">Marriage Place</label>
                                                        <textarea name="place_of_marriage" id="textareaMarriagePlace" class="form-control" cols="30" rows="2"
                                                            placeholder="Enter Place of Marriage"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card card-danger card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-cog"></i> System</h3>
                                        </div>
                                        <div class="card-body">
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
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save
                                Parent</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@stop

@section('css')
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop

@section('js')
    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/parents.js') }}"></script>
@stop
