@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="page-hero mb-4">
    <h1 class="h3 mb-1">Site settings</h1>
    <p class="mb-0 opacity-75">Change your site name, logo and icon.</p>
</div>

@include('partials.alerts')

<form method="post" action="/settings" enctype="multipart/form-data">
    @csrf
    <div class="card card-body mb-4">
        <label class="fw-bold mb-2" for="site_name">Site name</label>
        <input class="form-control" id="site_name" name="site_name" value="{{ old('site_name', $siteName) }}" required>
    </div>
    <div class="row g-4">
        @foreach ([['logo', 'Logo', $siteLogo, '.png,.jpg,.jpeg,.webp'], ['favicon', 'Site icon', $siteIcon, '.png,.ico']] as [$name, $label, $current, $accept])
            <div class="col-md-6">
                <div class="card team-card h-100"><div class="card-body text-center">
                    <h2 class="h6 fw-bold">{{ $label }}</h2>
                    <div class="d-flex align-items-center justify-content-center bg-light rounded mb-3" style="height:100px">
                        @if ($current)
                            <img src="{{ asset($current) }}" alt="{{ $label }}" style="max-height:70px;max-width:90%">
                        @else
                            <i class="far fa-image fa-2x text-muted"></i>
                        @endif
                    </div>
                    <input class="form-control" type="file" name="{{ $name }}" accept="{{ $accept }}">
                </div></div>
            </div>
        @endforeach
    </div>
    <div class="d-grid d-md-flex justify-content-md-end mt-4">
        <button class="btn btn-brand btn-lg px-5"><i class="fas fa-save me-2"></i>Save settings</button>
    </div>
</form>
@endsection