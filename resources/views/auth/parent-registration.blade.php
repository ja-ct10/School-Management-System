@extends('adminlte::auth.auth-page', ['auth_type' => 'register'])

@section('adminlte_css_pre')
<link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/form_styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">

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

@section('auth_header', __('adminlte::adminlte.register_message'))

@section('auth_body')
<h2 class="text-center font-bold text-xl mb-4">Create Your Account</h2>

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

            {{-- Birthdate --}}
            <div class="input-group mb-3">
                <input type="date" id="birthdate" name="birthdate" class="form-control" required>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-calendar {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                <span class="invalid-feedback" role="alert" id="birthdate_error"></span>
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
                        <a href="{{ $login_url }}">
                            {{ __('adminlte::adminlte.i_already_have_a_membership') }}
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
                <select id="city" name="city" class="form-control" required>
                    <option value="">Select City/Municipality</option>
                    {{-- Philippine Cities --}}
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
                <span class="invalid-feedback" role="alert" id="city_error"></span>
            </div>

            {{-- Province --}}
            <div class="input-group mb-3">
                <select id="province" name="province" class="form-control" required>
                    <option value="">Select Province</option>
                    {{-- Philippine Provinces --}}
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

@push('js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="{{ asset('js/toast.js') }}"></script>
<script src="{{ asset('js/parent/parent-registration.js') }}"></script>
@endpush
