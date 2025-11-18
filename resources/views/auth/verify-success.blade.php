@extends('adminlte::auth.auth-page', ['auth_type' => 'verify'])

@section('adminlte_css_pre')
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
@stop

@section('auth_header', __('Email Verification'))

@section('auth_body')
<div class="text-center">
    <div class="mb-4">
        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
    </div>
    <h2 class="text-success mb-3">Email Verified Successfully!</h2>
    <p class="mb-4">{{ $message }}</p>

    @if(isset($username))
    <div class="alert alert-info">
        <strong>Your username:</strong> {{ $username }}
    </div>
    @endif

    <div class="mt-4">
        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">
            <i class="fas fa-sign-in-alt"></i> Proceed to Login
        </a>
    </div>

    <div class="mt-3">
        <small class="text-muted">
            <strong>Security Reminder:</strong> Please change your password immediately after your first login.
        </small>
    </div>
</div>
@stop

@push('js')
<script src="{{ asset('js/toast.js') }}"></script>
@endpush
