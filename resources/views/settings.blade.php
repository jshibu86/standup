@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<main class="container py-4" style="max-width:640px">
    @if (session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <form method="post" action="/settings" enctype="multipart/form-data" class="card card-body">
        @csrf
        <h1 class="h4"><i class="fas fa-sliders-h me-2"></i>Site settings</h1>

        <label class="form-label mt-3">Site name</label>
        <input class="form-control" name="site_name" value="{{ old('site_name', $siteName) }}" required>

        <label class="form-label mt-3">Logo (PNG, JPG or WebP, up to 1 MB)</label>
        @if ($siteLogo) <img src="{{ asset($siteLogo) }}" alt="Current logo" height="48" class="align-self-start mb-2"> @endif
        <input class="form-control" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp">

        <label class="form-label mt-3">Site icon (PNG or ICO, square)</label>
        @if ($siteIcon) <img src="{{ asset($siteIcon) }}" alt="Current icon" width="32" height="32" class="mb-2"> @endif
        <input class="form-control" type="file" name="favicon" accept=".png,.ico">

        <button class="btn btn-brand mt-4"><i class="fas fa-save me-1"></i>Save settings</button>
    </form>
</main>
@endsection