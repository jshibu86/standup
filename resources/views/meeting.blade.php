@extends('layouts.app')
@section('title', 'Meeting mode')
@section('hideNav', 'yes')

@section('content')
<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Standup · {{ today()->format('d M Y') }}</h1>
    <div class="d-flex gap-2 align-items-center">
        <span class="stat"><strong id="timer">2:00</strong></span>
        <button class="btn btn-light btn-sm" id="fullscreen" aria-label="Full screen"><i class="fas fa-expand"></i></button>
        <a class="btn btn-light btn-sm" href="/team">Exit</a>
    </div>
</div>

<div id="meeting" class="carousel slide" data-bs-interval="false" data-bs-keyboard="false" data-bs-wrap="false">
    <div class="carousel-inner">
        @foreach ($members as $member)
            @php $update = $updates->get($member->id); @endphp
            <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                <div class="card card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <h2 class="mb-0">{{ $member->name }}</h2>
                        <span class="text-muted">{{ $loop->iteration }} of {{ $loop->count }}</span>
                    </div>

                    <div class="row g-3">
                        @foreach (['blockers' => 'Blockers', 'done' => 'Completed', 'plan' => "Today's plan"] as $field => $title)
                            <div class="col-md-4">
                                <h3 class="h5 {{ $field === 'blockers' ? 'text-danger' : '' }}">{{ $title }}</h3>
                                <ul>
                                    @forelse ($update?->$field ?? [] as $item)
                                        <li>{{ $item }}</li>
                                    @empty
                                        <li class="text-muted">{{ $update ? 'Nothing' : 'No update' }}</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>

                    <h3 class="h6 fw-bold mt-3">Action items</h3>
                    <ul class="actions">
                        @foreach ($items->get($member->id, []) as $action)
                            <li>{{ $action->text }} {{ $action->due_date?->format('(d M)') }}</li>
                        @endforeach
                    </ul>

                    <form class="action-form row g-2" method="post" action="/action-items">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                        <div class="col-md-7"><input class="form-control" name="text" placeholder="New action item" maxlength="500" required></div>
                        <div class="col-md-3"><input class="form-control" type="date" name="due_date" aria-label="Due date"></div>
                        <div class="col-md-2 d-grid"><button class="btn btn-brand">Add</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="d-flex justify-content-between mt-3">
    <button class="btn btn-outline-secondary" data-bs-target="#meeting" data-bs-slide="prev"><i class="fas fa-arrow-left me-1"></i>Previous</button>
    <button class="btn btn-brand" data-bs-target="#meeting" data-bs-slide="next">Next<i class="fas fa-arrow-right ms-1"></i></button>
</div>
@endsection

@push('scripts')
<script>
    const el = document.getElementById('meeting');
    const carousel = bootstrap.Carousel.getOrCreateInstance(el);
    const timer = document.getElementById('timer');
    let seconds = 120;

    setInterval(() => {
        if (seconds > 0) seconds--;
        timer.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    }, 1000);

    el.addEventListener('slid.bs.carousel', () => { seconds = 120; timer.textContent = '2:00'; });

    document.addEventListener('keydown', e => {
        if (e.target.matches('input, textarea')) return;
        if (e.key === 'ArrowRight') carousel.next();
        if (e.key === 'ArrowLeft') carousel.prev();
    });

    document.getElementById('fullscreen').addEventListener('click', () => {
        document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    });

    document.querySelectorAll('.action-form').forEach(form => form.addEventListener('submit', async e => {
        e.preventDefault();
        const response = await fetch(form.action, {
            method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }
        });
        if (!response.ok) return alert('Could not save the action item.');

        const li = document.createElement('li');
        li.textContent = form.elements.text.value;
        form.parentElement.querySelector('.actions').appendChild(li);
        form.reset();
    }));
</script>
@endpush