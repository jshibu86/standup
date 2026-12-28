@extends('layouts.app')
@section('title', 'Ask StandUp')

@section('content')
<div class="page-hero mb-4">
    <h1 class="h3 mb-1">Ask your standup</h1>
    <p class="mb-0 opacity-75">Answers come from the last 14 days of updates.</p>
</div>

@include('partials.alerts')

<form method="post" action="/ask" class="card card-body mb-3">
    @csrf
    <div class="input-group">
        <input class="form-control" id="question" name="question" maxlength="300" required
               placeholder="What is pending on the export feature?" value="{{ old('question', session('question')) }}">
        <button class="btn btn-brand px-4"><i class="fas fa-paper-plane me-1"></i>Ask</button>
    </div>
</form>

<div class="d-flex flex-wrap gap-2 mb-4">
    @foreach (['What is still pending?', 'What are the open blockers?', 'What was completed this week?'] as $sample)
        <button type="button" class="btn btn-sm btn-outline-secondary sample-q">{{ $sample }}</button>
    @endforeach
</div>

@if (session('answer'))
    <div class="card card-body speak-card">
        <div class="small fw-bold text-muted mb-2">{{ session('question') }}</div>
        <div style="white-space: pre-line">{{ session('answer') }}</div>
    </div>
    <p class="small text-muted mt-2">AI can make mistakes. Check important points against the updates.</p>
@endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.sample-q').forEach(button => button.addEventListener('click', () => {
        const input = document.getElementById('question');
        input.value = button.textContent;
        input.focus();
    }));
</script>
@endpush