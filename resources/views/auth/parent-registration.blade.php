@extends('adminlte::auth.auth-page', ['auth_type' => 'register'])

@section('adminlte_css_pre')
<link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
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
{{-- <h2 class="text-center font-bold text-xl mb-4">Create Your Account</h2> --}}

<ul class="nav nav-tabs" id="registrationTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="personal-tab" data-toggle="tab" href="#personal" role="tab" aria-controls="personal" aria-selected="true">Personal</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="contact-tab" data-toggle="tab" href="#contact" role="tab" aria-controls="contact" aria-selected="false">Contact</a>
    </li>
</ul>

<form id="registrationForm" action="{{ route('register') }}" method="post">
    @csrf
    <input type="hidden" name="role" value="parent">

    <div class="tab-content" id="registrationTabContent">
        <div class="tab-pane fade show active" id="personal" role="tabpanel" aria-labelledby="personal-tab">
            {{-- First Name --}}
            <div class="input-group mb-3">
                <input type="text" id="first_name" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" required placeholder="First Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('first_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Middle Name --}}
            <div class="input-group mb-3">
                <input type="text" id="middle_name" name="middle_name" class="form-control @error('middle_name') is-invalid @enderror" value="{{ old('middle_name') }}" placeholder="Middle Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('middle_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Last Name --}}
            <div class="input-group mb-3">
                <input type="text" id="last_name" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" required placeholder="Last Name">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('last_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- M.I. --}}
            <div class="input-group mb-3">
                <input type="text" id="middle_initial" name="middle_initial" class="form-control @error('middle_initial') is-invalid @enderror" value="{{ old('middle_initial') }}" placeholder="e.g. Jr., III">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-user {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('middle_initial')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Gender --}}
            <div class="input-group mb-3">
                <select id="gender" name="gender" class="form-control @error('gender') is-invalid @enderror" required>
                    <option value="">Select Gender</option>
                    <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                    <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                    <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-venus-mars {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('gender')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Civil Status --}}
            <div class="input-group mb-3">
                <select id="civil_status" name="civil_status" class="form-control @error('civil_status') is-invalid @enderror" required>
                    <option value="">Select Civil Status</option>
                    <option value="Single" {{ old('civil_status') == 'Single' ? 'selected' : '' }}>Single</option>
                    <option value="Married" {{ old('civil_status') == 'Married' ? 'selected' : '' }}>Married</option>
                    <option value="Widowed" {{ old('civil_status') == 'Widowed' ? 'selected' : '' }}>Widowed</option>
                    <option value="Divorced" {{ old('civil_status') == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-ring {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('civil_status')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Occupation --}}
            <div class="input-group mb-3">
                <input type="text" id="occupation" name="occupation" class="form-control @error('occupation') is-invalid @enderror" value="{{ old('occupation') }}" required placeholder="Occupation">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-briefcase {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('occupation')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="row">
                <div class="col-12">
                    <button type="button" class="btn btn-block {{ config('adminlte.classes_auth_btn', 'btn-flat btn-primary') }}" onclick="nextTab()">Next</button>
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
                <input type="text" id="house_no" name="house_no" class="form-control @error('house_no') is-invalid @enderror" value="{{ old('house_no') }}" placeholder="e.g. 123">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-home {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('house_no')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Street Name --}}
            <div class="input-group mb-3">
                <input type="text" id="street_name" name="street_name" class="form-control @error('street_name') is-invalid @enderror" value="{{ old('street_name') }}" placeholder="e.g. San Marino Street">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-road {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('street_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Barangay / Subdivision / Village --}}
            <div class="input-group mb-3">
                <input type="text" id="barangay" name="barangay" class="form-control @error('barangay') is-invalid @enderror" value="{{ old('barangay') }}" placeholder="e.g. Brgy. Sun Valley">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-map-marker {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('barangay')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- City / Municipality --}}
            <div class="input-group mb-3">
                <select id="city" name="city" class="form-control @error('city') is-invalid @enderror" required>
                    <option value="">Select City/Municipality</option>
                    {{-- Philippine Cities --}}
                    <option value="Manila" {{ old('city') == 'Manila' ? 'selected' : '' }}>Manila</option>
                    <option value="Quezon City" {{ old('city') == 'Quezon City' ? 'selected' : '' }}>Quezon City</option>
                    <option value="Makati" {{ old('city') == 'Makati' ? 'selected' : '' }}>Makati</option>
                    <option value="Pasig" {{ old('city') == 'Pasig' ? 'selected' : '' }}>Pasig</option>
                    <option value="Taguig" {{ old('city') == 'Taguig' ? 'selected' : '' }}>Taguig</option>
                    <option value="Cebu City" {{ old('city') == 'Cebu City' ? 'selected' : '' }}>Cebu City</option>
                    <option value="Davao City" {{ old('city') == 'Davao City' ? 'selected' : '' }}>Davao City</option>
                    <option value="Baguio" {{ old('city') == 'Baguio' ? 'selected' : '' }}>Baguio</option>
                    <option value="Iloilo City" {{ old('city') == 'Iloilo City' ? 'selected' : '' }}>Iloilo City</option>
                    <option value="Zamboanga City" {{ old('city') == 'Zamboanga City' ? 'selected' : '' }}>Zamboanga City</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-city {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('city')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Province --}}
            <div class="input-group mb-3">
                <select id="province" name="province" class="form-control @error('province') is-invalid @enderror" required>
                    <option value="">Select Province</option>
                    {{-- Philippine Provinces --}}
                    <option value="Metro Manila" {{ old('province') == 'Metro Manila' ? 'selected' : '' }}>Metro Manila</option>
                    <option value="Cebu" {{ old('province') == 'Cebu' ? 'selected' : '' }}>Cebu</option>
                    <option value="Davao del Sur" {{ old('province') == 'Davao del Sur' ? 'selected' : '' }}>Davao del Sur</option>
                    <option value="Benguet" {{ old('province') == 'Benguet' ? 'selected' : '' }}>Benguet</option>
                    <option value="Iloilo" {{ old('province') == 'Iloilo' ? 'selected' : '' }}>Iloilo</option>
                    <option value="Zamboanga del Sur" {{ old('province') == 'Zamboanga del Sur' ? 'selected' : '' }}>Zamboanga del Sur</option>
                    <option value="Bulacan" {{ old('province') == 'Bulacan' ? 'selected' : '' }}>Bulacan</option>
                    <option value="Pampanga" {{ old('province') == 'Pampanga' ? 'selected' : '' }}>Pampanga</option>
                    <option value="Batangas" {{ old('province') == 'Batangas' ? 'selected' : '' }}>Batangas</option>
                    <option value="Laguna" {{ old('province') == 'Laguna' ? 'selected' : '' }}>Laguna</option>
                </select>
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-map {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('province')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Telephone No. --}}
            <div class="input-group mb-3">
                <input type="text" id="telephone" name="telephone" class="form-control @error('telephone') is-invalid @enderror" value="{{ old('telephone') }}" placeholder="(02) 8123-4567">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-phone {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('telephone')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Cellphone No. --}}
            <div class="input-group mb-3">
                <input type="text" id="cellphone" name="cellphone" class="form-control @error('cellphone') is-invalid @enderror" value="{{ old('cellphone') }}" required placeholder="0917-123-4567">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-mobile-alt {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('cellphone')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            {{-- Email Address --}}
            <div class="input-group mb-3">
                <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="you@example.com">
                <div class="input-group-append">
                    <div class="input-group-text">
                        <span class="fas fa-envelope {{ config('adminlte.classes_auth_icon', '') }}"></span>
                    </div>
                </div>
                @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
                @enderror
            </div>

            <div class="row">
                <div class="col-6">
                    <button type="button" class="btn btn-block btn-secondary" onclick="prevTab()">Previous</button>
                </div>
                <div class="col-6">
                    <button type="submit" class="btn btn-block {{ config('adminlte.classes_auth_btn', 'btn-flat btn-primary') }}">Submit Application</button>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@push('js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="{{ asset('js/auth/parent-registration.js') }}"></script>
<script>
function nextTab() {
    $('#personal-tab').removeClass('active');
    $('#personal').removeClass('show active');
    $('#contact-tab').addClass('active');
    $('#contact').addClass('show active');
}

function prevTab() {
    $('#contact-tab').removeClass('active');
    $('#contact').removeClass('show active');
    $('#personal-tab').addClass('active');
    $('#personal').addClass('show active');
}
</script>
@endpush
