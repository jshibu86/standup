@extends('layouts.app')
@section('title', 'Weekly report')

@section('content')
<div class="page-hero mb-4">
    <h1 class="h3 mb-1">Weekly report</h1>
    <p class="mb-0 opacity-75">Built from confirmed updates. Check it before sharing.</p>
</div>

@include('partials.alerts')

<div class="d-flex flex-wrap gap-2 mb-4">
    @foreach ($teams as $team)
        <form method="post" action="/weekly-report/{{ $team->id }}">
            @csrf
            <button class="btn btn-brand"><i class="fas fa-magic me-1"></i>Generate for {{ $team->name }}</button>
        </form>
    @endforeach
</div>

@forelse ($reports as $report)
    <form method="post" action="/weekly-reports/{{ $report->id }}" class="card card-body mb-3">
        @csrf @method('put')
        <h2 class="h5">{{ $report->team->name }} · week of {{ \Carbon\Carbon::parse($report->week_start)->format('d M Y') }}</h2>
        <textarea class="form-control mb-3" name="content" rows="12">{{ $report->content }}</textarea>
        <div class="d-flex gap-2 justify-content-end">
            <a class="btn btn-outline-secondary" href="/weekly-reports/{{ $report->id }}/pdf" download><i class="fas fa-file-pdf me-1"></i>PDF</a>
            <button class="btn btn-brand"><i class="fas fa-save me-1"></i>Save</button>
        </div>
    </form>
@empty
    <div class="card card-body text-center text-muted">No reports yet.</div>
@endforelse
@endsection