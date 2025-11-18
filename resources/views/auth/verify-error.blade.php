@extends('adminlte::auth.auth-page', ['auth_type' => 'verify'])

@section('adminlte_css_pre')
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
@stop

@section('auth_header', __('Email Verification'))

@section('auth_body')
<div class="text-center">
    <div class="mb-4">
        <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
    </div>
    <h2 class="text-warning mb-3">Verification Failed</h2>
    <p class="mb-4">{{ $message }}</p>

    <div class="mt-4">
        <a href="{{ route('login') }}" class="btn btn-secondary btn-lg mr-2">
            <i class="fas fa-sign-in-alt"></i> Go to Login
        </a>
        <a href="{{ route('parent.register') }}" class="btn btn-primary btn-lg">
            <i class="fas fa-user-plus"></i> Register Again
        </a>
    </div>

    <div class="mt-4">
        <p class="text-muted">
            Need help? Contact our support team for assistance.
        </p>
    </div>
</div>
@stop

@push('js')
<script src="{{ asset('js/toast.js') }}"></script>
@endpush
