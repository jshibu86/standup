@extends('layouts.app')
@section('title', $connect ? 'Connect Gmail' : 'Sign in')
@section('hideNav', 'yes')
@section('mainClass', 'd-flex align-items-center justify-content-center min-vh-100')

@section('content')
<div class="card text-center p-4 m-3" style="max-width:380px">
    @if ($siteLogo)
        <img src="{{ asset($siteLogo) }}" alt="" height="64" class="mx-auto mb-3">
    @else
        <i class="fas fa-users fa-3x mb-3 text-primary"></i>
    @endif
    <h1 class="h4">{{ $siteName }}</h1>

    @if ($connect)
        <p class="text-muted">One time only: connect Gmail so we can read your work update mails.</p>
        <a class="btn btn-brand" href="/auth/google/connect"><i class="fas fa-envelope me-2"></i>Connect Gmail</a>
    @else
        <p class="text-muted">Sign in to see your daily update.</p>
        <a class="btn btn-brand" href="/auth/google"><i class="fab fa-google me-2"></i>Sign in with Google</a>
    @endif
</div>
@endsection