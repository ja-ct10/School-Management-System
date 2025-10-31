@extends('adminlte::page')

@section('title', $title)

@section('content_header')
    <h1 class="text-bold">{{ $title }}</h1>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    {{-- Main Card for Enrollment List --}}
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title text-bold">{{ $card_title }}</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" id="modal-btn-new">
                                    <i class="fas fa-plus"></i> New Enrollment
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            {{-- Filter Section --}}
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="fltr_grade_level">Filter by Grade Level:</label>
                                        <select id="fltr_grade_level" class="form-control select2">
                                            <option value="">All Grade Levels</option>
                                            @foreach ($grade_levels as $key => $grade_level)
                                                <option value="{{ $key }}">{{ strtoupper($grade_level) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="fltr_school_year">Filter by School Year:</label>
                                        <select id="fltr_school_year" class="form-control select2"
                                            data-default="{{ $default_school_year }}">
                                            <option value="">All School Years</option>
                                            @foreach ($school_years as $school_year)
                                                <option value="{{ $school_year->_uuid }}">
                                                    {{ strtoupper($school_year->name) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            {{-- DataTable --}}
                            <div class="table-responsive">
                                <table id="tblMain" class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr>
                                            @foreach ($ths as $th)
                                                <th class="text-center">{{ $th }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="{{ count($ths) }}" class="text-center">Waiting for server
                                                connection...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- New/Edit Enrollment Modal --}}
        <div class="modal fade" id="modal-new" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title">Enrollment Form</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="stepper-enrollment" class="bs-stepper">
                            {{-- Stepper Header --}}
                            <div class="bs-stepper-header" role="tablist">
                                <div class="step" data-target="#step-student-details">
                                    <button type="button" class="step-trigger" role="tab">
                                        <span class="bs-stepper-circle"><i class="fas fa-user-graduate"></i></span>
                                        <span class="bs-stepper-label">Student Details1</span>
                                    </button>
                                </div>
                                <div class="line"></div>
                                <div class="step" data-target="#step-fees">
                                    <button type="button" class="step-trigger" role="tab">
                                        <span class="bs-stepper-circle"><i class="fas fa-file-invoice-dollar"></i></span>
                                        <span class="bs-stepper-label">Fees & Payment</span>
                                    </button>
                                </div>
                                <div class="line"></div>
                                <div class="step" data-target="#step-documents">
                                    <button type="button" class="step-trigger" role="tab">
                                        <span class="bs-stepper-circle"><i class="fas fa-file-upload"></i></span>
                                        <span class="bs-stepper-label">Documents</span>
                                    </button>
                                </div>
                                <div class="line"></div>
                                <div class="step" data-target="#step-review">
                                    <button type="button" class="step-trigger" role="tab">
                                        <span class="bs-stepper-circle"><i class="fas fa-clipboard-check"></i></span>
                                        <span class="bs-stepper-label">Review & Save</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Stepper Content --}}
                            <div class="bs-stepper-content">
                                <form id="formNew" class="modern-form" novalidate>
                                    <input type="hidden" name="id" id="id">

                                    {{-- Step 1: Student Details --}}
                                    <div id="step-student-details" class="content" role="tabpanel">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-6 text-center">
                                                    <label for="selectStudent">Student</label>
                                                    <select name="student_id" id="selectStudent"
                                                        class="form-control required select2-single status-select">
                                                        <option disabled selected value="">Select Student</option>
                                                        @foreach ($students as $student)
                                                            <option value="{{ $student->_uuid }}">
                                                                {{ strtoupper($student->name) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-3 text-center">
                                                    <label for="selectGradeLevel">Grade Level</label>
                                                    <select name="grade_level" id="selectGradeLevel"
                                                        class="form-control required status-select">
                                                        <option disabled selected value="">Grade Level</option>
                                                        @foreach ($grade_levels as $key => $grade_level)
                                                            <option value="{{ $key }}">
                                                                {{ strtoupper($grade_level) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group col-md-3 text-center">
                                                    <label for="selectSchoolYear">School Year</label>
                                                    <select name="school_year_id" id="selectSchoolYear"
                                                        class="form-control required status-select"
                                                        data-default="{{ $default_school_year }}">
                                                        <option disabled selected value="">School Year</option>
                                                        @foreach ($school_years as $school_year)
                                                            <option value="{{ $school_year->_uuid }}">
                                                                {{ strtoupper($school_year->name) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row justify-content-center">
                                                <div class="form-group col-md-3 text-center">
                                                    <label for="selectNewEnrollee">New Enrollee?</label>
                                                    <select name="is_new" id="selectNewEnrollee"
                                                        class="form-control required status-select" data-default="0">
                                                        <option value="0">No</option>
                                                        <option value="1">Yes</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row" id="new-enrollee"></div>
                                            <div id="kinder_completion_container" style="display: none;"
                                                class="row justify-content-center">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input"
                                                        name="kinder_completion" id="kinder_completion" value="1">
                                                    <label class="form-check-label" for="kinder_completion">Kinder
                                                        Completion Certificate Submitted</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-end mt-4">
                                            <button type="button" class="btn btn-primary" onclick="stepper.next()">Next
                                                <i class="fas fa-arrow-right"></i></button>
                                        </div>
                                    </div>

                                    {{-- Step 2: Fees & Payment --}}
                                    <div id="step-fees" class="content" role="tabpanel">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="card card-info card-outline">
                                                    <div class="card-header">
                                                        <h3 class="card-title text-bold">Tuition and Other Fees</h3>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="row">
                                                            <div class="form-group col-md-6 text-center">
                                                                <label for="tuition_fee_amount">Tuition Fee Amount</label>
                                                                <input type="text"
                                                                    class="form-control fee-amount-input"
                                                                    name="tuition_fee_amount" id="tuition_fee_amount"
                                                                    value="0" data-default="0">
                                                                <div class="text-muted small fee-validation-message"></div>
                                                            </div>
                                                            <div class="form-group col-md-6 text-center"><label
                                                                    for="selectMOP">Mode Of Payment (Tuition)</label>
                                                                <select id="selectMOP" name="selectMOP"
                                                                    class="form-control required status-select">
                                                                    <option disabled selected value="">Select Mode of
                                                                        Payment</option>
                                                                    <option value="0">Full Payment</option>
                                                                    <option value="1">Installment</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div id="installment_options_container"
                                                            class="row border-top pt-3 mt-3"></div>
                                                        <hr>
                                                        <div id="fees">{{-- Dynamic fees will be injected here by JS --}}</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="card card-success card-outline">
                                                    <div class="card-header">
                                                        <h3 class="card-title text-bold">Payment Summary</h3>
                                                    </div>
                                                    <div class="card-body" id="summary_container">{{-- Summary will be injected here by JS --}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary"
                                                onclick="stepper.previous()"><i class="fas fa-arrow-left"></i>
                                                Previous</button>
                                            <button type="button" class="btn btn-primary" onclick="stepper.next()">Next
                                                <i class="fas fa-arrow-right"></i></button>
                                        </div>
                                    </div>

                                    {{-- Step 3: Documents --}}
                                    <div id="step-documents" class="content" role="tabpanel">
                                        <div id="documents-disabled-message" class="alert alert-warning text-center">
                                            <i class="fas fa-exclamation-triangle"></i> Please save the enrollment details
                                            first to enable document uploads.
                                        </div>
                                        <div id="documents-content">
                                            <div id="upload-errors" class="alert alert-danger" style="display: none;">
                                            </div>
                                            <div class="card border-primary mb-3">
                                                <div class="card-header">
                                                    <h6 class="card-title text-bold mb-0"><i
                                                            class="fas fa-cloud-upload-alt"></i> Upload New Document</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row d-flex align-items-end">
                                                        <div class="form-group col-md-5">
                                                            <label for="document_type"
                                                                class="form-label d-block mb-2 text-start">
                                                                <i class="fas fa-list me-2"></i> Choose Document Type
                                                            </label>
                                                            <select id="document_type" class="form-control">
                                                                <option value="">Select Document Type</option>
                                                                <option value="psa_birth_certificate">Learner's PSA Birth
                                                                    Certificate</option>
                                                                <option value="form_138">Report Card / Form 138</option>
                                                                <option value="good_moral_certificate">Certificate of Good
                                                                    Moral Character</option>
                                                                <option value="kinder_completion_certificate">Kindergarten
                                                                    Certificate of Completion</option>
                                                                {{-- <option value="others">Others</option> --}}
                                                            </select>
                                                        </div>

                                                        <div class="form-group col-md-5 text-center">
                                                            <label for="document_file">Select File</label>
                                                            <div class="custom-file">
                                                                <input type="file" id="document_file"
                                                                    class="custom-file-input"
                                                                    accept=".pdf,.jpg,.jpeg,.png" multiple>
                                                                <label class="custom-file-label"
                                                                    for="document_file">Choose file</label>
                                                            </div>
                                                        </div>
                                                        <div class="form-group col-md-2">
                                                            <button type="button" id="add_document"
                                                                class="btn btn-primary btn-block"><i
                                                                    class="fas fa-plus"></i> Add</button>
                                                        </div>
                                                    </div>
                                                    <div id="upload_status" class="mt-2"></div>
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="card mt-3">
                                                <div class="card-header">
                                                    <h5 class="card-title text-bold">Uploaded Documents</h5>
                                                </div>
                                                <div class="card-body p-0">
                                                    <div id="document-list-container">{{-- Existing documents will be loaded here via JavaScript --}}</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary"
                                                onclick="stepper.previous()"><i class="fas fa-arrow-left"></i>
                                                Previous</button>
                                            <button type="button" class="btn btn-primary" onclick="stepper.next()">Next
                                                <i class="fas fa-arrow-right"></i></button>
                                        </div>
                                    </div>

                                    {{-- Step 4: Review & Save --}}
                                    <div id="step-review" class="content" role="tabpanel">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="form-group col-md-8 text-center">
                                                    <label for="notes">Notes</label>
                                                    <textarea class="form-control" rows="3" name="notes" id="notes"
                                                        placeholder="Add any relevant notes for this enrollment..."></textarea>
                                                </div>
                                                <div class="form-group col-md-4 text-center">
                                                    <label for="selectStatus">Enrollment Status</label>
                                                    <select name="is_active" id="selectStatus"
                                                        class="form-control required status-select" data-default="1">
                                                        <option value="1">Active</option>
                                                        <option value="0">Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="alert alert-info mt-3">
                                                <h5><i class="icon fas fa-info-circle"></i> Almost Done!</h5>
                                                Please review all information in the previous steps before saving.
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary"
                                                onclick="stepper.previous()"><i class="fas fa-arrow-left"></i>
                                                Previous</button>
                                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i>
                                                Save Enrollment</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-end">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@stop

@section('css')
    <link rel="stylesheet" href="/vendor/bs-stepper/css/bs-stepper.min.css">
    <link rel="stylesheet" href="/css/enrollments.css?<?= env('JS_VERSION') ?>">
    <link rel="stylesheet" href="/css/admin_custom.css">
@stop

@section('js')
    <script src="/vendor/bs-stepper/js/bs-stepper.min.js"></script>
    <script src="/vendor/bs-custom-file-input/bs-custom-file-input.min.js"></script>

    <script>
        const grade_levels = @json($grade_levels);

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize Stepper
            window.stepper = new Stepper(document.querySelector('#stepper-enrollment'), {
                linear: false, // Set to false to allow jumping between steps for easier editing
                animation: true
            });

            // Initialize bs-custom-file-input
            bsCustomFileInput.init();
        });
    </script>

    <script src="{{ mix('js/client-admin/admin_custom.js') }}"></script>
    <script src="{{ mix('js/client-admin/enrollments.js') }}"></script>
@stop
