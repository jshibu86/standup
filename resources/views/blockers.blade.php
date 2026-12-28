@extends('layouts.app')
@section('title', 'Blocker board')

@section('content')
@php
    $columns = [
        'open' => ['Open', 'fa-exclamation-circle', '#dc2626'],
        'progress' => ['In progress', 'fa-spinner', '#d97706'],
        'resolved' => ['Resolved', 'fa-check-circle', '#16a34a'],
    ];
    $owners = $people->keyBy('id');
@endphp

<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Blocker board</h1>
        <p class="mb-0 opacity-75">Drag cards to update their status.</p>
    </div>
    <div class="d-flex gap-2">
        <div class="stat"><strong>{{ $blockers->where('status', '!=', 'resolved')->count() }}</strong><span>Active</span></div>
        <div class="stat"><strong>{{ $blockers->filter->isOverdue()->count() }}</strong><span>Overdue</span></div>
        <div class="stat"><strong>{{ $blockers->where('status', 'resolved')->count() }}</strong><span>Resolved</span></div>
    </div>
</div>

@include('partials.alerts')

<div class="d-flex flex-wrap gap-2 mb-3">
    <input type="search" class="form-control" style="max-width:320px" id="search" placeholder="Search blocker or person" aria-label="Search">
    <button type="button" class="btn btn-outline-secondary" id="mine" aria-pressed="false"><i class="fas fa-user me-1"></i>Only mine</button>
</div>

<div class="row g-3">
    @foreach ($columns as $status => [$title, $icon, $color])
        @php $cards = $blockers->where('status', $status); @endphp
        <div class="col-lg-4">
            <div class="board-wrap" style="--col: {{ $color }}">
                <h2 class="h6 fw-bold d-flex align-items-center mb-3">
                    <i class="fas {{ $icon }} me-2" style="color:var(--col)"></i>{{ $title }}
                    <span class="badge rounded-pill ms-auto count-badge">{{ $cards->count() }}</span>
                </h2>

                <div class="board-col" data-status="{{ $status }}">
                    @foreach ($cards as $blocker)
                        @php
                            $owner = $owners->get($blocker->owner_id);
                            $mine = $blocker->user_id === auth()->id() || $blocker->owner_id === auth()->id();
                        @endphp
                        <div class="card board-card {{ $blocker->isOverdue() ? 'overdue' : '' }}"
                             data-url="/blockers/{{ $blocker->id }}" data-mine="{{ $mine ? 1 : 0 }}"
                             data-text="{{ Str::lower($blocker->text.' '.$blocker->user->name.' '.$owner?->name) }}">
                            <div class="card-body p-3">
                                <div class="fw-semibold mb-2">{{ $blocker->text }}</div>

                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <span class="chip"><i class="far fa-clock me-1"></i>{{ (int) $blocker->created_at->diffInDays(now()) }}d old</span>
                                    @if ($blocker->due_date)
                                        <span class="chip {{ $blocker->isOverdue() ? 'chip-danger' : '' }}">
                                            <i class="far fa-calendar-alt me-1"></i>{{ $blocker->due_date->isToday() ? 'Due today' : $blocker->due_date->format('d M') }}
                                        </span>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="avatar avatar-sm">{{ Str::upper(Str::substr($blocker->user->name, 0, 1)) }}</span>
                                    <span class="me-auto">{{ $blocker->user->name }}</span>
                                    <span class="text-muted">{{ $owner ? 'Owner: '.$owner->name : 'No owner' }}</span>
                                </div>

                                <details class="mt-2">
                                    <summary class="small text-muted"><i class="fas fa-sliders-h me-1"></i>Manage</summary>

                                    <form method="post" action="/blockers/{{ $blocker->id }}" class="mt-2">
                                        @csrf @method('patch')
                                        <label class="small">Status</label>
                                        <select class="form-select form-select-sm" name="status" onchange="this.form.requestSubmit()">
                                            @foreach ($columns as $value => [$label])
                                                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>

                                    @if ($leadOf->contains($blocker->user_id))
                                        <form method="post" action="/blockers/{{ $blocker->id }}" class="mt-2">
                                            @csrf @method('patch')
                                            <label class="small">Owner</label>
                                            <select class="form-select form-select-sm mb-2" name="owner_id">
                                                <option value="">No owner</option>
                                                @foreach ($people as $person)
                                                    <option value="{{ $person->id }}" @selected($blocker->owner_id === $person->id)>{{ $person->name }}</option>
                                                @endforeach
                                            </select>
                                            <label class="small">Due date</label>
                                            <div class="input-group input-group-sm">
                                                <input class="form-control" type="date" name="due_date" value="{{ $blocker->due_date?->toDateString() }}">
                                                <button class="btn btn-brand">Save</button>
                                            </div>
                                        </form>
                                        <form method="post" action="/blockers/{{ $blocker->id }}" class="text-end mt-2"
                                              onsubmit="return confirm('Delete this blocker?')">
                                            @csrf @method('delete')
                                            <button class="btn btn-sm btn-link text-danger p-0"><i class="fas fa-trash-alt me-1"></i>Delete</button>
                                        </form>
                                    @endif
                                </details>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script>
    document.querySelectorAll('.board-col').forEach(column => Sortable.create(column, {
        group: 'blockers',
        animation: 180,
        ghostClass: 'drag-ghost',
        filter: 'select, input, button, summary, label',
        preventOnFilter: false,
        delay: 150,
        delayOnTouchOnly: true,
        async onEnd(event) {
            if (event.from === event.to) return;

            const response = await fetch(event.item.dataset.url, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ status: event.to.dataset.status })
            });
            if (!response.ok) alert('Could not move the card.');
            location.reload();
        }
    }));

    const search = document.getElementById('search');
    const mine = document.getElementById('mine');

    function filterCards() {
        const term = search.value.trim().toLowerCase();
        const onlyMine = mine.classList.contains('active');

        document.querySelectorAll('.board-card').forEach(card => {
            card.hidden = !card.dataset.text.includes(term) || (onlyMine && card.dataset.mine !== '1');
        });
    }

    search.addEventListener('input', filterCards);
    mine.addEventListener('click', () => {
        mine.setAttribute('aria-pressed', mine.classList.toggle('active'));
        filterCards();
    });
</script>
@endpush