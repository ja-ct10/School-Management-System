@extends('adminlte::auth.auth-page', ['auth_type' => 'login'])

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

@section('auth_header', 'Sign in to your account')

@section('auth_body')
<form action="{{ $login_url }}" method="post">
    @csrf

    {{-- Login field --}}
    <div class="input-group mb-3">
        <input type="text" id="login" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login') }}" required autocomplete="login" autofocus placeholder="Email or Username">

        <div class="input-group-append">
            <div class="input-group-text">
                <span class="fas fa-envelope {{ config('adminlte.classes_auth_icon', '') }}"></span>
            </div>
        </div>

        @error('login')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>

    {{-- Password field --}}
    <div class="input-group mb-3">
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ __('adminlte::adminlte.password') }}">

        <div class="input-group-append">
            <div class="input-group-text">
                <span class="fas fa-lock {{ config('adminlte.classes_auth_icon', '') }}"></span>
            </div>
        </div>

        @error('password')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
        @enderror
    </div>
<div class="d-flex justify-content-between align-items-center">
    {{-- Remember Me --}}
    <div class="icheck-primary" title="{{ __('adminlte::adminlte.remember_me_hint') }}">
        <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
        <label for="remember">
            {{ __('adminlte::adminlte.remember_me') }}
        </label>
    </div>

    {{-- Password reset link --}}
    @if($password_reset_url)
    <p class="my-0">
        <a href="{{ $password_reset_url }}">
            {{ 'Forgot password?' }}
        </a>
    </p>
    @endif
</div>

    {{-- Login field --}}
    <div class="row justify-content-center mt-3">
        <div class="col-12">
            <button type=submit class="btn {{ config('adminlte.classes_auth_btn', 'btn-flat btn-primary') }}" style="width: 100%;">
                <span class="fas fa-sign-in-alt"></span>
                {{ __('adminlte::adminlte.sign_in') }}
            </button>
        </div>
    </div>

</form>
@stop

@section('auth_footer')

{{-- Parent Registration link --}}
<p class="my-0 justify-content-center d-flex">
    Don't have an account?&nbsp;
    <a href="{{ route('parent.register') }}">
        Register here.
    </a>
</p>
@stop
</div>
