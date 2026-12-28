@extends('layouts.app')
@section('title', 'My update')

@section('content')
@php
    $meta = [
        'done' => ['Completed', 'fa-check-circle'],
        'pending' => ['Pending', 'fa-hourglass-half'],
        'blockers' => ['Blockers', 'fa-exclamation-triangle'],
        'plan' => ["Today's plan", 'fa-bullseye'],
    ];
    $confirmed = (bool) $update?->confirmed_at;
    $brief = $update?->brief ?? [];
@endphp

<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Hello, {{ auth()->user()->name }}</h1>
        <p class="mb-2 opacity-75">{{ today()->format('l, d M Y') }}</p>
        <span class="badge rounded-pill bg-light text-dark">
            {{ $confirmed ? 'Confirmed '.$update->confirmed_at->format('h:i A') : ($update ? 'Draft: please check' : 'Not generated') }}
        </span>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        @if ($update)
            @foreach ($fields as $field)
                <div class="stat"><strong>{{ count($update->$field) }}</strong><span>{{ $meta[$field][0] }}</span></div>
            @endforeach
        @endif
        <form method="post" action="{{ route('update.generate') }}" id="generateForm">
            @csrf
            <button class="btn btn-light fw-semibold" @disabled($confirmed)><i class="fas fa-magic me-1"></i>Generate from mail</button>
        </form>
    </div>
</div>

@include('partials.alerts')

@if (! $update)
    <div class="card text-center p-5">
        <i class="far fa-envelope-open fa-3x text-muted mb-3"></i>
        <h2 class="h5">No update yet for today</h2>
        <p class="text-muted mb-0">Send a mail with the subject "work update", then click Generate from mail.</p>
    </div>
@else
    @if (! empty($brief['summary']))
        <div class="card card-body summary-card mb-4">
            <span class="small fw-bold text-uppercase text-muted">Today at a glance</span>
            <p class="fs-5 mb-0">{{ implode(' ', $brief['summary']) }}</p>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            @if (! empty($brief['speak']))
                <div class="card card-body speak-card mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h5 fw-bold mb-0"><i class="fas fa-microphone me-2 text-primary"></i>Say this in the meeting</h2>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="copySpeak"><i class="far fa-copy me-1"></i>Copy</button>
                    </div>
                    <p class="mb-0 lh-lg" id="speakText">{{ implode(' ', $brief['speak']) }}</p>
                </div>
            @endif
            <form method="post" action="{{ route('update.confirm') }}" id="updateForm">
                @csrf
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 fw-bold mb-0">My points</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="editToggle"><i class="fas fa-pen me-1"></i>Edit</button>
                </div>

                <div class="row g-3">
                    @foreach ($fields as $field)
                        <div class="col-md-6">
                            <div class="card field-card field-{{ $field }} h-100">
                                <div class="card-body">
                                    <h3 class="h6 fw-bold"><i class="fas {{ $meta[$field][1] }} field-icon me-2"></i>{{ $meta[$field][0] }}</h3>
                                    <ul class="points view-mode">
                                        @forelse ($update->$field as $item)
                                            <li>{{ $item }}</li>
                                        @empty
                                            <li class="text-muted">Nothing here</li>
                                        @endforelse
                                    </ul>
                                    <textarea class="form-control edit-mode" name="{{ $field }}" aria-label="{{ $meta[$field][0] }}"
                                        placeholder="One point per line">{{ old($field, implode("\n", $update->$field)) }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="row mt-4">
                    <div class="col-lg-12">
                        <div class="card card-body mb-3 git-side">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                                <h2 class="h6 fw-bold mb-0 me-auto text-truncate">{{ auth()->user()->name }}</h2>
                                <span class="badge rounded-pill {{ $confirmed ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $confirmed ? 'Confirmed' : 'Draft' }}
                                </span>
                            </div>

                            @include('partials.git-map', ['user' => auth()->user(), 'open' => false])
                        </div>
                    </div>
                </div>
                <div class="d-grid d-md-flex justify-content-md-end mt-3">
                    <button class="btn btn-brand btn-lg px-5"><i class="fas fa-check-double me-2"></i>{{ $confirmed ? 'Save changes' : 'Confirm update' }}</button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            @foreach ([
                'prepare' => ['Prepare today', 'fa-clipboard-check text-success'],
                'contact' => ['Contact', 'fa-phone-alt text-primary'],
                'scheduled' => ['Scheduled and due', 'fa-clock text-warning'],
            ] as $key => [$title, $icon])
                <div class="card card-body mb-3">
                    <h2 class="h6 fw-bold mb-3"><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h2>
                    @forelse ($brief[$key] ?? [] as $item)
                        @if ($key === 'prepare')
                            <label class="member check-item small"><input type="checkbox" class="form-check-input m-0"><span>{{ $item }}</span></label>
                        @else
                            <div class="member small">{{ $item }}</div>
                        @endif
                    @empty
                        <p class="small text-muted mb-0">Nothing mentioned</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.getElementById('generateForm').addEventListener('submit', function () {
        const button = this.querySelector('button');
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Reading your mail...';
    });

    document.getElementById('editToggle')?.addEventListener('click', function () {
        const editing = document.getElementById('updateForm').classList.toggle('editing');
        this.textContent = editing ? 'Close editor' : 'Edit';
    });

    document.getElementById('copySpeak')?.addEventListener('click', async function () {
        await navigator.clipboard.writeText(document.getElementById('speakText').textContent.trim());
        this.textContent = 'Copied';
    });
    document.querySelectorAll('.git-side .git-map').forEach(map => {
        map.scrollLeft = map.scrollWidth;
    });
</script>
@endpush