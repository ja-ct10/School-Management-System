@extends('adminlte::auth.auth-page', ['auth_type' => 'register'])

@section('adminlte_css_pre')
<link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/form_styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
<style>
    body.register-page, body.login-page {
        font-family: 'DM Sans', system-ui, -apple-system, sans-serif !important;
        background: linear-gradient(135deg, #fafafa 0%, #e4e4e7 100%) !important;
        -webkit-font-smoothing: antialiased;
    }

    .login-logo a, .register-logo a {
        font-weight: 700 !important;
        font-size: 1.375rem !important;
        color: #18181b !important;
        letter-spacing: -0.025em;
    }

    .login-logo img, .register-logo img {
        opacity: 0.9;
    }

    .card {
        border-radius: 16px !important;
        border: 1px solid #e4e4e7 !important;
        box-shadow: 0 4px 24px rgba(0, 0, 0, 0.05) !important;
    }

    .card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #e4e4e7 !important;
        color: #18181b !important;
        font-weight: 600;
        padding: 1.1rem 1.25rem !important;
    }

    .card-body {
        padding: 1.25rem !important;
    }

    .nav-tabs {
        border-bottom: 2px solid #e4e4e7;
        margin-bottom: 1.1rem;
    }

    .nav-tabs .nav-link {
        border: none !important;
        color: #a1a1aa;
        font-weight: 500;
        font-size: 0.8125rem;
        padding: 0.6rem 1.1rem;
        border-radius: 8px 8px 0 0;
        transition: all 150ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .nav-tabs .nav-link.active {
        color: #4f46e5 !important;
        border-bottom: 2px solid #4f46e5 !important;
        background: transparent;
        font-weight: 600;
    }

    .nav-tabs .nav-link:hover:not(.active) {
        color: #52525b;
        background: #fafafa;
    }

    .form-control {
        border-radius: 8px !important;
        border: 1px solid #e4e4e7 !important;
        padding: 0.6rem 0.8rem !important;
        font-size: 0.8125rem !important;
        transition: all 150ms cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    .form-control:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.15) !important;
    }

    .input-group-text {
        border-radius: 0 8px 8px 0 !important;
        border: 1px solid #e4e4e7 !important;
        border-left: none !important;
        background: #f4f4f5 !important;
        color: #a1a1aa !important;
    }

    .btn-primary, .btn-flat.btn-primary {
        background: #4f46e5 !important;
        border-color: #4f46e5 !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
        padding: 0.6rem 1.1rem !important;
        transition: all 150ms cubic-bezier(0.22, 1, 0.36, 1) !important;
        box-shadow: none !important;
    }

    .btn-primary:hover, .btn-flat.btn-primary:hover {
        background: #4338ca !important;
        transform: translateY(-0.5px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2) !important;
    }

    .btn-secondary {
        border-radius: 8px !important;
        border: 1px solid #e4e4e7 !important;
        background: #ffffff !important;
        color: #52525b !important;
        font-weight: 500 !important;
        padding: 0.6rem 1.1rem !important;
    }

    .btn-secondary:hover {
        background: #f4f4f5 !important;
        border-color: #d4d4d8 !important;
    }

    a {
        color: #4f46e5;
        transition: color 120ms;
    }

    a:hover {
        color: #4338ca;
    }

    .terms-link {
        color: #4f46e5;
        cursor: pointer;
        text-decoration: underline;
        font-weight: 500;
    }
    .terms-link:hover {
        color: #4338ca;
    }
    .terms-checkbox {
        margin-top: 15px;
        margin-bottom: 15px;
    }
    .modal-content {
        border-radius: 16px !important;
        border: 1px solid #e4e4e7 !important;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.12) !important;
    }
    .modal-header {
        padding: 1.1rem 1.25rem !important;
        border-bottom: 1px solid #e4e4e7 !important;
    }
    .modal-body {
        max-height: 60vh;
        overflow-y: auto;
        padding: 1.25rem !important;
        font-size: 0.8125rem;
        line-height: 1.65;
        color: #52525b;
    }
    .modal-body h6 {
        color: #18181b;
        font-weight: 600;
        margin-top: 1.1rem;
        margin-bottom: 0.4rem;
    }
    .modal-footer {
        border-top: 1px solid #e4e4e7 !important;
        padding: 0.85rem 1.25rem !important;
    }
</style>
@stop

@php( $login_url = View::getSection('login_url') ?? config('adminlte.login_url', 'login') )
@php( $register_url = View::getSection('register_url') ?? config('adminlte.register_url', 'register') )
@php( $password_reset_url = View::getSection('password_reset_url') ?? config('adminlte.password_reset_url', 'password/reset') )

@if (config('adminlte.use_route_url', false))
@php( $login_url = $login_url ? route($login_url) : '' )
@php( $register_url = $register_url ? route($register_url) : '' )
@php( $password_reset_url = $password_reset_url ? route($password_reset_url) : '' )
@else
@php( $login_url = $login_url ? url($login_url) : '' )
@php( $register_url = $register_url ? url($register_url) : '' )
@php( $password_reset_url = $password_reset_url ? url($password_reset_url) : '' )
@endif

@section('auth_header', 'Create Your Account')

@section('auth_body')

<ul class="nav nav-tabs" id="registrationTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="personal-tab" data-toggle="tab" href="#personal" role="tab" aria-controls="personal" aria-selected="true">Personal</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="contact-tab" data-toggle="tab" href="#contact" role="tab" aria-controls="contact" aria-selected="false">Contact</a>
    </li>
</ul>

<form id="registrationForm">
    @csrf
    <input type="hidden" name="role" value="parent">

    <div class="tab-content" id="registrationTabContent">
        <div class="tab-pane fade show active" id="personal" role="tabpanel" aria-labelledby="personal-tab">
            {{-- First Name --}}
            <div class="input-group mb-3">
                <input type="text" id="first_name" name="first_name" class="form-control" required placeholder="First Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="first_name_error"></span>
            </div>

            {{-- Middle Name --}}
            <div class="input-group mb-3">
                <input type="text" id="middle_name" name="middle_name" class="form-control" placeholder="Middle Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="middle_name_error"></span>
            </div>

            {{-- Last Name --}}
            <div class="input-group mb-3">
                <input type="text" id="last_name" name="last_name" class="form-control" required placeholder="Last Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="last_name_error"></span>
            </div>

            {{-- Suffix --}}
            <div class="input-group mb-3">
                <input type="text" id="suffix" name="suffix" class="form-control" placeholder="Suffix (optional)">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="suffix_error"></span>
            </div>

            {{-- Gender --}}
            <div class="input-group mb-3">
                <select id="gender" name="gender" class="form-control" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-venus-mars {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="gender_error"></span>
            </div>

            {{-- Civil Status --}}
            <div class="input-group mb-3">
                <select id="civil_status" name="civil_status" class="form-control" required>
                    <option value="">Select Civil Status</option>
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Widowed">Widowed</option>
                    <option value="Divorced">Divorced</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-ring {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="civil_status_error"></span>
            </div>

            {{-- Occupation --}}
            <div class="input-group mb-3">
                <input type="text" id="occupation" name="occupation" class="form-control" required placeholder="Occupation">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-briefcase {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="occupation_error"></span>
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="button" id="nextTabBtn" class="btn btn-block {{ config('adminlte.classes_auth_btn', 'btn-flat btn-primary') }}">Next</button>
                    @if($login_url)
                    <p class="text-center mt-3 mb-0">
                        Already have an account?&nbsp;
                        <a href="{{ $login_url }}">
                            {{ 'Sign in!' }}
                        </a>
                    </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="contact" role="tabpanel" aria-labelledby="contact-tab">
            {{-- House No. / Lot No. --}}
            <div class="input-group mb-3">
                <input type="text" id="house_no" name="house_no" class="form-control" placeholder="e.g. 123">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-home {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="house_no_error"></span>
            </div>

            {{-- Street Name --}}
            <div class="input-group mb-3">
                <input type="text" id="street_name" name="street_name" class="form-control" placeholder="e.g. San Marino Street">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-road {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="street_name_error"></span>
            </div>

            {{-- Barangay / Subdivision / Village --}}
            <div class="input-group mb-3">
                <input type="text" id="barangay" name="barangay" class="form-control" placeholder="e.g. Brgy. Sun Valley">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-map-marker {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="barangay_error"></span>
            </div>

            {{-- City / Municipality --}}
            <div class="input-group mb-3">
                <select id="city_municipality" name="city_municipality" class="form-control" required>
                    <option value="">Select City/Municipality</option>
                    <option value="Manila">Manila</option>
                    <option value="Quezon City">Quezon City</option>
                    <option value="Makati">Makati</option>
                    <option value="Pasig">Pasig</option>
                    <option value="Taguig">Taguig</option>
                    <option value="Cebu City">Cebu City</option>
                    <option value="Davao City">Davao City</option>
                    <option value="Baguio">Baguio</option>
                    <option value="Iloilo City">Iloilo City</option>
                    <option value="Zamboanga City">Zamboanga City</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-city {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="city_municipality_error"></span>
            </div>

            {{-- Province --}}
            <div class="input-group mb-3">
                <select id="province" name="province" class="form-control" required>
                    <option value="">Select Province</option>
                    <option value="Metro Manila">Metro Manila</option>
                    <option value="Cebu">Cebu</option>
                    <option value="Davao del Sur">Davao del Sur</option>
                    <option value="Benguet">Benguet</option>
                    <option value="Iloilo">Iloilo</option>
                    <option value="Zamboanga del Sur">Zamboanga del Sur</option>
                    <option value="Bulacan">Bulacan</option>
                    <option value="Pampanga">Pampanga</option>
                    <option value="Batangas">Batangas</option>
                    <option value="Laguna">Laguna</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-map {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="province_error"></span>
            </div>

            {{-- Telephone No. --}}
            <div class="input-group mb-3">
                <input type="text" id="telephone" name="telephone" class="form-control" placeholder="(02) 8123-4567">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-phone {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="telephone_error"></span>
            </div>

            {{-- Cellphone No. --}}
            <div class="input-group mb-3">
                <input type="text" id="cellphone" name="cellphone" class="form-control" required placeholder="0917-123-4567">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-mobile-alt {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="cellphone_error"></span>
            </div>

            {{-- Email Address --}}
            <div class="input-group mb-3">
                <input type="email" id="email" name="email" class="form-control" required placeholder="you@example.com">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-envelope {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="email_error"></span>
            </div>

            {{-- Terms and Conditions Checkbox --}}
            <div class="terms-checkbox">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="agree_terms" name="agree_terms" required>
                    <label class="custom-control-label" for="agree_terms">
                        I agree to the 
                        <span class="terms-link" id="termsLink">Terms and Conditions</span> 
                        and 
                        <span class="terms-link" id="privacyLink">Privacy Policy</span>
                    </label>
                </div>
                <span class="invalid-feedback d-block" role="alert" id="agree_terms_error"></span>
            </div>

            <div class="row">
                <div class="col-6">
                    <button type="button" id="prevTabBtn" class="btn btn-block btn-secondary">Previous</button>
                </div>
                <div class="col-6">
                    <button type="button" id="registerBtn" class="btn btn-block {{ config('adminlte.classes_auth_btn', 'btn-flat btn-primary') }}">Register</button>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

<!-- Success Modal -->
<div class="modal fade" id="successModal" tabindex="-1" role="dialog" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="successModalLabel">Registration Successful</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p id="successMessage">Registration successful! Welcome to the system.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="continueBtn">Continue to Login</button>
            </div>
        </div>
    </div>
</div>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" role="dialog" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsModalLabel">Terms and Conditions – Enroll360</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <h6>1. Acceptance of Terms</h6>
                <p>By registering and using <strong>Enroll360</strong>, you acknowledge that you have read, understood, and agree to be legally bound by these Terms and Conditions. If you do not accept these terms, please do not proceed with account creation or system use.</p>

                <h6>2. User Registration</h6>
                <p>You agree that all information provided during registration is accurate, complete, and up-to-date. You are solely responsible for maintaining the security of your login credentials and for all activities performed under your account.</p>

                <h6>3. Parent/Guardian Responsibilities</h6>
                <p>As a registered parent or legal guardian, you confirm that:</p>
                <ul>
                    <li>You have lawful authority to manage your child's enrollment and academic records.</li>
                    <li>Your contact details and personal information will be kept accurate and updated.</li>
                    <li>You will regularly review system notifications, announcements, and school communications.</li>
                    <li>You will ensure timely settlement of tuition and other school-related fees.</li>
                </ul>

                <h6>4. Student Information Handling</h6>
                <p>By using Enroll360, you authorize the school to:</p>
                <ul>
                    <li>Collect, store, and process student information in accordance with DepEd and Philippine Data Privacy Act guidelines.</li>
                    <li>Maintain academic, disciplinary, and attendance records electronically.</li>
                    <li>Share necessary information with authorized school personnel only.</li>
                    <li>Contact you regarding student performance, school activities, and administrative updates.</li>
                </ul>

                <h6>5. Enrollment, Tuition, and Fees</h6>
                <p>You understand that:</p>
                <ul>
                    <li>Enrollment approval is subject to school policies, grade level requirements, and available slots.</li>
                    <li>All tuition and miscellaneous fees must be paid based on the schedule issued by the school.</li>
                    <li>Late payments may incur penalties or account restrictions as per school guidelines.</li>
                    <li>Refunds or cancellations follow the school's official refund policy.</li>
                </ul>

                <h6>6. System Usage Guidelines</h6>
                <p>You agree to use Enroll360 responsibly and not to:</p>
                <ul>
                    <li>Attempt unauthorized access to system modules, data, or administrative tools.</li>
                    <li>Share your login credentials with unauthorized individuals.</li>
                    <li>Engage in any activity that may disrupt system operations or compromise data security.</li>
                    <li>Misuse any information obtained through the system.</li>
                </ul>

                <h6>7. Communication and Notifications</h6>
                <p>By creating an account, you consent to receive:</p>
                <ul>
                    <li>Email notifications regarding enrollment, updates, and student-related information.</li>
                    <li>SMS alerts for urgent announcements.</li>
                    <li>Billing reminders and payment confirmations.</li>
                    <li>System advisories and scheduled maintenance notices.</li>
                </ul>

                <h6>8. Accuracy of Information</h6>
                <p>You are responsible for ensuring that all data submitted through the system is accurate. The school is not liable for issues arising from incorrect, incomplete, or outdated information provided by users.</p>

                <h6>9. Account Suspension or Termination</h6>
                <p>The school reserves the right to suspend, restrict, or terminate accounts that:</p>
                <ul>
                    <li>Violate any portion of these Terms and Conditions.</li>
                    <li>Are found to contain fraudulent or misleading information.</li>
                    <li>Are used in ways that compromise system integrity or security.</li>
                    <li>Fail to comply with established school rules and policies.</li>
                </ul>

                <h6>10. Limitation of Liability</h6>
                <p>Enroll360, the school, and system providers shall not be held liable for:</p>
                <ul>
                    <li>System downtime, maintenance periods, or technical interruptions.</li>
                    <li>Loss of data caused by technical issues beyond reasonable control.</li>
                    <li>Unauthorized access resulting from user negligence or credential sharing.</li>
                    <li>Actions or decisions made based on system-displayed information.</li>
                </ul>

                <h6>11. Updates to Terms</h6>
                <p>The school may revise these Terms and Conditions when necessary. Continued use of the system after such updates signifies your acceptance of the revised terms.</p>

                <h6>12. Governing Law</h6>
                <p>These Terms and Conditions are governed by the laws of the Republic of the Philippines, including the Data Privacy Act of 2012 and relevant DepEd regulations.</p>

                <h6>13. Contact Information</h6>
                <p>For questions, clarifications, or concerns regarding these Terms, please contact the school administration using the official contact details provided in the system.</p>

                <p class="mt-3"><strong>Last Updated:</strong> November 2025</p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="acceptTermsBtn">Accept</button>
            </div>
        </div>
    </div>
</div>

<!-- Privacy Policy Modal -->
<div class="modal fade" id="privacyModal" tabindex="-1" role="dialog" aria-labelledby="privacyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="privacyModalLabel">Privacy Policy – Enroll360</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <h6>1. Introduction</h6>
                <p>This Privacy Policy describes how <strong>Enroll360</strong> collects, uses, stores, and protects your personal information. We are committed to complying with the <strong>Data Privacy Act of 2012 (Republic Act 10173)</strong>, its Implementing Rules and Regulations, and all applicable laws of the Philippines.</p>

                <h6>2. Information We Collect</h6>
                <p><strong>Personal Information</strong> (from parents/guardians and students):</p>
                <ul>
                    <li>Parent/Guardian: Name, contact numbers, email address, address, civil status, occupation</li>
                    <li>Student: Full name, birthdate, gender, grade level, learner profile, academic and behavioral records</li>
                    <li>Emergency Contacts: Names and contact details</li>
                    <li>Financial Details: Billing records, payment history, transaction information</li>
                </ul>

                <p><strong>Technical Information</strong> collected automatically:</p>
                <ul>
                    <li>IP address and device identifiers</li>
                    <li>Browser type and device specifications</li>
                    <li>Login timestamps and activity logs</li>
                    <li>System usage analytics and preferences</li>
                </ul>

                <h6>3. How We Use Your Information</h6>
                <p>Your information is used for the following purposes:</p>
                <ul>
                    <li><strong>Enrollment and Student Services:</strong> Managing applications, academic records, attendance, and class assignments</li>
                    <li><strong>Parent Communications:</strong> Sending announcements, reminders, updates, and school notices</li>
                    <li><strong>Financial Transactions:</strong> Processing payments, generating statements, managing balances</li>
                    <li><strong>Student Safety:</strong> Maintaining accurate emergency contact information</li>
                    <li><strong>System Enhancement:</strong> Improving platform performance and user experience</li>
                    <li><strong>Compliance:</strong> Meeting DepEd and government reporting requirements</li>
                </ul>

                <h6>4. Data Protection and Security</h6>
                <p>We use administrative, physical, and technical safeguards to secure your data, including:</p>
                <ul>
                    <li>SSL/TLS encryption for data transmission</li>
                    <li>Strong password and authentication policies</li>
                    <li>Role-based access controls for school personnel</li>
                    <li>Regular system updates and security audits</li>
                    <li>Scheduled data backups and disaster recovery mechanisms</li>
                </ul>

                <h6>5. Data Sharing and Disclosure</h6>
                <p>Your data may be accessed or shared only with authorized parties:</p>
                <ul>
                    <li><strong>School Staff:</strong> Teachers and administrators who require information to perform school functions</li>
                    <li><strong>Government Agencies:</strong> When required by law (e.g., DepEd reporting)</li>
                    <li><strong>Third-Party Providers:</strong> System hosting, payment processors, or service partners bound by confidentiality agreements</li>
                    <li><strong>Emergency Contacts:</strong> In situations affecting a student's health or safety</li>
                </ul>

                <p>We do <strong>not</strong> sell or rent personal information for marketing or commercial purposes.</p>

                <h6>6. Data Retention</h6>
                <p>We retain data only for as long as necessary:</p>
                <ul>
                    <li>Student Records: For the duration of enrollment and up to 5 years after</li>
                    <li>Academic Transcripts: Permanently, in accordance with school and DepEd policies</li>
                    <li>Financial Records: As required by accounting and tax laws</li>
                    <li>System Logs: Up to 2 years for audit and security monitoring</li>
                </ul>

                <h6>7. Your Rights Under the Data Privacy Act</h6>
                <p>You have the following rights:</p>
                <ul>
                    <li><strong>Right to Access:</strong> Request a copy of your personal data</li>
                    <li><strong>Right to Correction:</strong> Request updates or corrections to inaccurate information</li>
                    <li><strong>Right to Erasure:</strong> Request deletion of data (subject to legal limits)</li>
                    <li><strong>Right to Object:</strong> Refuse processing for certain purposes</li>
                    <li><strong>Right to Data Portability:</strong> Request transfer of your information to another institution</li>
                    <li><strong>Right to Withdraw Consent:</strong> Withdraw consent at any time (may affect system access)</li>
                </ul>

                <h6>8. Cookies and Tracking Tools</h6>
                <p>Enroll360 uses cookies to:</p>
                <ul>
                    <li>Maintain login sessions</li>
                    <li>Remember preferences</li>
                    <li>Enhance system performance</li>
                    <li>Help prevent unauthorized access</li>
                </ul>
                <p>You may disable cookies, but some system features may not function properly.</p>

                <h6>9. Children’s Privacy</h6>
                <p>We safeguard children’s information by ensuring:</p>
                <ul>
                    <li>Only essential student data is collected</li>
                    <li>Parent or guardian consent is required for data processing</li>
                    <li>Access is restricted to authorized personnel</li>
                    <li>Compliance with child protection and data privacy guidelines</li>
                </ul>

                <h6>10. Policy Updates</h6>
                <p>We may revise this Privacy Policy as needed. Users will be informed through:</p>
                <ul>
                    <li>Email notifications</li>
                    <li>System announcements</li>
                    <li>Updated policy notices within Enroll360</li>
                </ul>

                <h6>11. Data Breach Response</h6>
                <p>In case of a data breach, we will:</p>
                <ul>
                    <li>Notify the National Privacy Commission (NPC) within 72 hours</li>
                    <li>Inform affected users promptly</li>
                    <li>Provide guidance on protective steps you may take</li>
                    <li>Investigate and implement corrective actions</li>
                </ul>

                <h6>12. Contact Information</h6>
                <p>For privacy concerns or to exercise your rights, you may contact:</p>
                <p>
                    <strong>Data Protection Officer (DPO)</strong><br>
                    [Your School Name or Enroll360 Partner School]<br>
                    [School Address]<br>
                    Email: dpo@schoolname.edu.ph<br>
                    Phone: [School Contact Number]
                </p>

                <p>You may also reach the National Privacy Commission:</p>
                <p>
                    <strong>National Privacy Commission (NPC)</strong><br>
                    5th Floor, PICC Complex, Pasay City<br>
                    Email: info@privacy.gov.ph<br>
                    Website: https://www.privacy.gov.ph
                </p>

                <h6>13. Compliance with Philippine Laws</h6>
                <p>This Privacy Policy complies with the following regulations:</p>
                <ul>
                    <li>Data Privacy Act of 2012 (RA 10173)</li>
                    <li>NPC Circulars and Advisory Opinions</li>
                    <li>DepEd Data Privacy and Child Protection Guidelines</li>
                    <li>Other relevant laws and standards</li>
                </ul>

                <p class="mt-3"><strong>Last Updated:</strong> November 2025</p>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="acceptPrivacyBtn">Accept</button>
            </div>
        </div>
    </div>
</div>


@push('js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="{{ asset('js/toast.js') }}"></script>
<script src="{{ asset('js/parent/parent-registration.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
@endpush