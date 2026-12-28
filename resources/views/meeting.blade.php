@extends('layouts.app')
@section('title', 'Meeting mode')
@section('hideNav', 'yes')
@section('mainClass', 'container-fluid meeting-wrap py-3')

@section('content')
<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h1 class="h3 mb-1">Daily standup</h1>
        <span class="opacity-75">{{ today()->format('l, d M Y') }} ·
            {{ $updates->count() }}/{{ $members->count() }} updates ·
            {{ $updates->sum(fn ($u) => count($u->blockers)) }} blockers</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <div class="stat"><strong id="timer">2:00</strong><span>Speaking time</span></div>
        <button class="btn btn-light" id="pause" aria-label="Pause timer"><i class="fas fa-pause"></i></button>
        <button class="btn btn-light" id="fullscreen" aria-label="Full screen"><i class="fas fa-expand"></i></button>
        <a class="btn btn-light" href="/team"><i class="fas fa-times me-1"></i>Exit</a>
    </div>
</div>

<div class="progress mb-3" style="height:6px"><div class="progress-bar" id="progress"></div></div>

<div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
    @foreach ($members as $member)
        <button type="button" class="person {{ $loop->first ? 'active' : '' }}" data-bs-target="#meeting" data-bs-slide-to="{{ $loop->index }}">
            <span class="avatar">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
            {{ $member->name }}
            @if (count($updates->get($member->id)?->blockers ?? [])) <i class="fas fa-exclamation-circle text-danger"></i> @endif
        </button>
    @endforeach
</div>

<div id="meeting" class="carousel slide" data-bs-interval="false" data-bs-keyboard="false" data-bs-wrap="false">
    <div class="carousel-inner">
        @foreach ($members as $member)
            @php $update = $updates->get($member->id); @endphp
            <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar avatar-lg">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
                    <div class="me-auto">
                        <h2 class="mb-0">{{ $member->name }}</h2>
                        <span class="text-muted">{{ implode(' ', $update?->brief['summary'] ?? []) ?: ($update ? '' : 'No update received') }}</span>
                    </div>
                    <span class="text-muted">{{ $loop->iteration }} of {{ $loop->count }}</span>
                </div>

                <div class="row g-3 mb-3">
                    @foreach ([
                        'blockers' => ['Blockers', 'fa-exclamation-triangle'],
                        'done' => ['Completed', 'fa-check-circle'],
                        'pending' => ['Pending', 'fa-hourglass-half'],
                        'plan' => ["Today's plan", 'fa-bullseye'],
                    ] as $field => [$title, $icon])
                        <div class="col-md-6 col-xl-3">
                            <div class="card field-card field-{{ $field }} h-100"><div class="card-body">
                                <h3 class="h5 fw-bold"><i class="fas {{ $icon }} field-icon me-2"></i>{{ $title }}</h3>
                                <ul class="points fs-5">
                                    @forelse ($update?->$field ?? [] as $item)
                                        <li>{{ $item }}</li>
                                    @empty
                                        <li class="text-muted">Nothing</li>
                                    @endforelse
                                </ul>
                            </div></div>
                        </div>
                    @endforeach
                </div>

                <div class="card card-body">
                    <h3 class="h5 fw-bold"><i class="fas fa-thumbtack text-warning me-2"></i>Action items</h3>
                    <div class="actions">
                        @foreach ($items->get($member->id, []) as $action)
                            <form class="done-form member" method="post" action="/action-items/{{ $action->id }}">
                                @csrf @method('patch')
                                <button class="icon-btn" aria-label="Mark done"><i class="fas fa-check"></i></button>
                                <span>{{ $action->text }} {{ $action->due_date?->format('(d M)') }}</span>
                            </form>
                        @endforeach
                    </div>
                    <form class="action-form row g-2 mt-1" method="post" action="/action-items">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                        <div class="col-md-7"><input class="form-control" name="text" placeholder="New action item" maxlength="500" required></div>
                        <div class="col-md-3"><input class="form-control" type="date" name="due_date" aria-label="Due date"></div>
                        <div class="col-md-2 d-grid"><button class="btn btn-brand"><i class="fas fa-plus me-1"></i>Add</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="d-flex justify-content-between mt-3">
    <button class="btn btn-outline-secondary btn-lg" data-bs-target="#meeting" data-bs-slide="prev"><i class="fas fa-arrow-left me-2"></i>Previous</button>
    <a class="btn btn-success btn-lg d-none" id="finish" href="/team"><i class="fas fa-flag-checkered me-2"></i>Finish</a>
    <button class="btn btn-brand btn-lg" id="next" data-bs-target="#meeting" data-bs-slide="next">Next<i class="fas fa-arrow-right ms-2"></i></button>
</div>
@endsection

@push('scripts')
<script>
    const el = document.getElementById('meeting');
    const carousel = bootstrap.Carousel.getOrCreateInstance(el);
    const people = document.querySelectorAll('.person');
    const timer = document.getElementById('timer');
    let seconds = 120, paused = false;

    function draw() {
        timer.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        timer.classList.toggle('time-low', seconds <= 20);
    }

    function show(index) {
        people.forEach((p, i) => p.classList.toggle('active', i === index));
        document.getElementById('progress').style.width = ((index + 1) / people.length * 100) + '%';
        const last = index === people.length - 1;
        document.getElementById('finish').classList.toggle('d-none', !last);
        document.getElementById('next').classList.toggle('d-none', last);
        seconds = 120;
        draw();
    }

    show(0);
    el.addEventListener('slid.bs.carousel', e => show(e.to));
    setInterval(() => { if (!paused && seconds > 0) { seconds--; draw(); } }, 1000);

    document.getElementById('pause').addEventListener('click', function () {
        paused = !paused;
        this.innerHTML = '<i class="fas fa-' + (paused ? 'play' : 'pause') + '"></i>';
    });

    document.getElementById('fullscreen').addEventListener('click', () => {
        document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    });

    document.addEventListener('keydown', e => {
        if (e.target.matches('input, textarea')) return;
        if (e.key === 'ArrowRight') carousel.next();
        if (e.key === 'ArrowLeft') carousel.prev();
    });

    // Runs before the layout's loader, so saving does not show it
    document.addEventListener('submit', async e => {
        const form = e.target;
        e.preventDefault();

        const response = await fetch(form.action, {
            method: 'POST', body: new FormData(form), redirect: 'manual',
            headers: { Accept: 'application/json' }
        });
        const saved = response.ok || response.type === 'opaqueredirect';
        if (!saved) return alert('Could not save. Please try again.');

        if (form.matches('.done-form')) return form.remove();

        const item = await response.json();
        const row = document.createElement('form');
        row.className = 'done-form member';
        row.method = 'post';
        row.action = '/action-items/' + item.id;
        row.innerHTML = '<input type="hidden" name="_token" value="' + form.elements._token.value + '">'
            + '<input type="hidden" name="_method" value="patch">'
            + '<button class="icon-btn" aria-label="Mark done"><i class="fas fa-check"></i></button><span></span>';
        row.querySelector('span').textContent = item.text;
        form.parentElement.querySelector('.actions').appendChild(row);
        form.reset();
    });
</script>
@endpush