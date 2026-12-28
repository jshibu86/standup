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
    <div class="card mb-4"><div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h4 mb-0">{{ $report->team->name }}</h2>
                <span class="text-muted">Week of {{ \Carbon\Carbon::parse($report->week_start)->format('d M Y') }}</span>
            </div>
            <a class="btn btn-brand pdf-btn" href="/weekly-reports/{{ $report->id }}/pdf" download><i class="fas fa-file-pdf me-1"></i>Download PDF</a>
        </div>

        <div class="row g-2 mb-3">
            @foreach ($report->stats() as $label => $value)
                <div class="col-6 col-md-3"><div class="report-stat"><strong>{{ $value }}</strong><span>{{ $label }}</span></div></div>
            @endforeach
        </div>

        <div class="row g-3">
            @foreach ($report->sections() as $title => $points)
                <div class="{{ $title === 'Summary' ? 'col-12' : 'col-md-6' }}">
                    <div class="report-box h-100">
                        <h3 class="h6 fw-bold text-uppercase">{{ $title }}</h3>
                        <ul class="points">
                            @foreach ($points as $point) <li>{{ $point }}</li> @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>

        <details class="mt-3">
            <summary class="fw-semibold"><i class="fas fa-pen me-1"></i>Edit report</summary>
            <form method="post" action="/weekly-reports/{{ $report->id }}" class="mt-2">
                @csrf @method('put')
                <textarea class="form-control mb-2" name="content" rows="14">{{ $report->content }}</textarea>
                <div class="text-end"><button class="btn btn-brand"><i class="fas fa-save me-1"></i>Save</button></div>
            </form>
        </details>
    </div></div>
@empty
    <div class="card card-body text-center text-muted p-5"><i class="far fa-file-alt fa-3x mb-3"></i>No reports yet.</div>
@endforelse
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.pdf-btn').forEach(button => button.addEventListener('click', async e => {
        e.preventDefault();
        if (button.dataset.busy) return;

        const original = button.innerHTML;
        button.dataset.busy = '1';
        button.classList.add('disabled');
        button.setAttribute('aria-disabled', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Preparing PDF...';

        try {
            const response = await fetch(button.href);
            if (!response.ok || !response.headers.get('content-type')?.includes('application/pdf')) {
                throw new Error('Not a PDF');
            }

            const url = URL.createObjectURL(await response.blob());
            const link = document.createElement('a');
            link.href = url;
            link.download = response.headers.get('content-disposition')?.match(/filename="?([^";]+)"?/)?.[1]
                || 'weekly-report.pdf';
            link.addEventListener('click', event => event.stopPropagation()); // no page loader
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 10000);
        } catch (error) {
            alert('Could not create the PDF. Please try again.');
        } finally {
            button.innerHTML = original;
            button.classList.remove('disabled');
            button.removeAttribute('aria-disabled');
            delete button.dataset.busy;
        }
    }));
</script>
@endpush