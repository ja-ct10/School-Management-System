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
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary">
                        <h4 class="modal-title">Enrollment Form</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <div id="stepper-enrollment" class="bs-stepper">

                            <!-- Stepper Header -->
                            <div class="bs-stepper-header" role="tablist">
                                <div class="step" data-target="#step-student-details">
                                    <button type="button" class="step-trigger" role="tab">
                                        <span class="bs-stepper-circle"><i class="fas fa-user-graduate"></i></span>
                                        <span class="bs-stepper-label">Student Details</span>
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

                            <!-- Stepper Content -->
                            <div class="bs-stepper-content">
                                <form id="formNew" class="modern-form" novalidate enctype="multipart/form-data">
                                    <input type="hidden" name="id" id="id">

                                    <!-- STEP 1: STUDENT DETAILS -->
                                    <div id="step-student-details" class="content" role="tabpanel">
                                        <div class="card-body">
                                            <div class="form-group">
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

                                            <div class="form-group">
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

                                            <div class="form-group">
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

                                            <div class="form-group">
                                                <label class="text-bold">Tuition Fee</label>
                                                <p id="display_tuition_fee"
                                                    class="form-control-plaintext text-primary text-lg">₱0.00</p>
                                                <input type="hidden" id="tuition_fee_amount" name="tuition_fee_amount"
                                                    value="0">
                                            </div>

                                            <div class="form-group">
                                                <label for="selectNewEnrollee">New Enrollee?</label>
                                                <select name="is_new" id="selectNewEnrollee"
                                                    class="form-control required status-select" data-default="0">
                                                    <option value="0">No</option>
                                                    <option value="1">Yes</option>
                                                </select>
                                            </div>

                                            <div id="new-enrollee"></div>

                                            <div id="kinder_completion_container" style="display:none;"
                                                class="form-check">
                                                <input type="checkbox" class="form-check-input" name="kinder_completion"
                                                    id="kinder_completion" value="1">
                                                <label class="form-check-label" for="kinder_completion">Kinder Completion
                                                    Certificate Submitted</label>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end mt-4">
                                            <button type="button" class="btn btn-primary" onclick="stepper.next()">
                                                Next <i class="fas fa-arrow-right"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- STEP 2: DOCUMENTS -->
                                    <div id="step-documents" class="content" role="tabpanel">
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="birth_certificate">Birth Certificate</label>
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input"
                                                        id="birth_certificate" name="birth_certificate">
                                                    <label class="custom-file-label" for="birth_certificate">Choose
                                                        file</label>
                                                </div>
                                                <!-- Badge container for displaying document file -->
                                                <div id="badge-birth-certificate" class="mt-2"></div>
                                            </div>

                                            <div class="form-group">
                                                <label for="good_moral">Good Moral Certificate</label>
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="good_moral"
                                                        name="good_moral">
                                                    <label class="custom-file-label" for="good_moral">Choose file</label>
                                                </div>
                                                <!-- Badge container for displaying document file -->
                                                <div id="badge-good-moral" class="mt-2"></div>
                                            </div>

                                            <div class="form-group">
                                                <label for="report_card">Latest Report Card</label>
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="report_card"
                                                        name="report_card">
                                                    <label class="custom-file-label" for="report_card">Choose file</label>
                                                </div>
                                                <!-- Badge container for displaying document file -->
                                                <div id="badge-report-card" class="mt-2"></div>
                                            </div>

                                            <div class="form-group">
                                                <label for="other_documents">Kindergarten Certificate of Completion</label>
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input"
                                                        id="kinder_completion_certificate"
                                                        name="kinder_completion_certificate">
                                                    <label class="custom-file-label"
                                                        for="kinder_completion_certificate">Choose file</label>
                                                </div>
                                                <!-- Badge container for displaying document file -->
                                                <div id="badge-kinder-completion-certificate" class="mt-2"></div>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary"
                                                onclick="stepper.previous()">
                                                <i class="fas fa-arrow-left"></i> Previous
                                            </button>
                                            <button type="button" class="btn btn-primary" onclick="stepper.next()">
                                                Next <i class="fas fa-arrow-right"></i>
                                            </button>
                                        </div>
                                    </div>


                                    <!-- STEP 3: REVIEW & SAVE -->
                                    <div id="step-review" class="content" role="tabpanel">
                                        <div class="card-body">
                                            <h5 class="text-bold mb-4 text-center">Review Your Enrollment</h5>

                                            <div class="container">
                                                <!-- Student Details -->
                                                <div class="form-group row justify-content-center">
                                                    <label
                                                        class="col-md-4 col-form-label font-weight-bold">Student:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_student" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Grade
                                                        Level:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_grade_level" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">School
                                                        Year:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_school_year" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Tuition
                                                        Fee:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_tuition_fee" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">New
                                                        Enrollee:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_is_new" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <!-- Status Dropdown -->
                                                <div class="form-group row justify-content-center" id="div_status">
                                                    <label class="col-md-4 col-form-label font-weight-bold"
                                                        for="selectStatusReview">Status:</label>
                                                    <div class="col-md-6">
                                                        <select name="status" id="status" class="form-control"
                                                            disabled readonly>
                                                            <option value="Approved">Approved</option>
                                                            <option value="Rejected">Rejected</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <!-- Remarks Textarea -->
                                                <div class="form-group row justify-content-center" id="div_remarks">
                                                    <label class="col-md-4 col-form-label font-weight-bold"
                                                        for="remarks">Remarks:</label>
                                                    <div class="col-md-6">
                                                        <textarea readonly disabled id="remarks" name="remarks" class="form-control" rows="3"
                                                            placeholder="Add remarks..."></textarea>
                                                    </div>
                                                </div>

                                                {{-- <h6 class="text-bold mt-4 text-center">Uploaded Documents</h6>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Birth
                                                        Certificate:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_birth_certificate" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Good Moral
                                                        Certificate:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_good_moral" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Report
                                                        Card:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_report_card" class="mb-0 text-primary"></p>
                                                    </div>
                                                </div>

                                                <div class="form-group row justify-content-center">
                                                    <label class="col-md-4 col-form-label font-weight-bold">Kindergarten
                                                        Certificate of Completion:</label>
                                                    <div class="col-md-6">
                                                        <p id="review_kinder_completion_certificate"
                                                            class="mb-0 text-primary"></p>
                                                    </div>
                                                </div> --}}
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-between mt-4">
                                            <button type="button" class="btn btn-secondary"
                                                onclick="stepper.previous()">
                                                <i class="fas fa-arrow-left"></i> Previous
                                            </button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-save"></i> Save Enrollment
                                            </button>
                                        </div>
                                    </div>




                                </form>
                            </div>

                        </div>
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

        const mainURL = @json(env('APP_URL'));
    </script>


    <script src="{{ mix('js/parent/admin_custom.js') }}"></script>
    <script src="{{ mix('js/parent/enrollments.js') }}"></script>
@stop
