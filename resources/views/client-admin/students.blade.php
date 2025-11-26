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
                                <i class="fas fa-plus"></i>New Student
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

        <div class="modal fade" id="modal-new" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title">New Student Details</h4>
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
                                            <h3 class="card-title text-bold"><i class="fas fa-user-shield"></i> Guardian
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-6">
                                                    <label for="selectParent">Parent/Guardian</label>
                                                    <select name="parent_user_id" id="selectParent"
                                                        class="form-control required status-select">
                                                        <option disabled selected value="">Select Parent/Guardian
                                                        </option>
                                                        @foreach ($parents as $parent)
                                                            <option value="{{ $parent->_uuid }}">{{ $parent->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label for="selectRelationship">Relationship</label>
                                                    <select name="parent_relation_id" id="selectRelationship"
                                                        class="form-control required status-select">
                                                        <option disabled selected value="">Select Relationship
                                                        </option>
                                                        <option value="1">Father</option>
                                                        <option value="0">Mother</option>
                                                        <option value="2">Guardian</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card card-info card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-id-card"></i> Student Identity
                                            </h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="inputLrn">Learner Reference Number (LRN)</label>
                                                <input type="text" class="form-control" name="lrn"
                                                    id="inputLrn" placeholder="Enter Learner Reference Number">
                                            </div>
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
                                    <div class="card card-purple card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-praying-hands"></i> Other
                                                Information</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputNationality">Nationality</label>
                                                    <input type="text" class="form-control required" name="nationality"
                                                        id="inputNationality" placeholder="Enter Nationality"
                                                        data-default="Filipino">
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label for="inputReligion">Religion</label>
                                                    <input type="text" class="form-control required" name="religion"
                                                        id="inputReligion" placeholder="Enter Religion">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="col-md-6">
                                    <div class="card card-success card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-birthday-cake"></i> Personal
                                                Details</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputBirthDate">Birth Date</label>
                                                    <input type="date" class="form-control required"
                                                        name="date_of_birth" id="inputBirthDate">
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label for="selectGender">Gender</label>
                                                    <select name="gender" id="selectGender"
                                                        class="form-control required status-select">
                                                        <option disabled selected value="">Select Gender</option>
                                                        <option value="1">Male</option>
                                                        <option value="0">Female</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="inputEmail">Active Email</label>
                                                <input type="email" class="form-control required" name="email"
                                                    id="inputEmail" placeholder="Enter Active Email Address">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card card-warning card-outline">
                                        <div class="card-header">
                                            <h3 class="card-title text-bold"><i class="fas fa-map-marked-alt"></i> Contact
                                                Details</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-6">
                                                    <label for="inputTelNo">Telephone No.</label>
                                                    <input type="text" class="form-control" name="tel_no"
                                                        id="inputTelNo" placeholder="Enter Telephone Number">
                                                </div>
                                                <div class="form-group col-md-6">
                                                    <label for="inputCPNo">Cellphone No.</label>
                                                    <input type="text" class="form-control" name="cp_no"
                                                        id="inputCPNo" placeholder="Enter Cellphone Number">
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label for="textareaAddress">Address</label>
                                                <textarea name="address" id="textareaAddress" class="form-control required" cols="30" rows="2"
                                                    placeholder="Enter Complete Address"></textarea>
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
                                Student</button>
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
    <script src="{{ mix('js/client-admin/students.js') }}"></script>
@stop
