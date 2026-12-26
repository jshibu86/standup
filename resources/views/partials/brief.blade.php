<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5 fw-bold mb-3"><i class="fas fa-comments me-2 text-primary"></i>Your meeting brief</h2>
        <div class="row g-3">
            @foreach ([
                'speak' => ['Say this in the meeting', 'fa-microphone', 'text-primary'],
                'prepare' => ['Prepare for today', 'fa-clipboard-check', 'text-success'],
                'scheduled' => ['Scheduled and due', 'fa-clock', 'text-warning'],
            ] as $key => [$title, $icon, $color])
                <div class="col-md-4">
                    <h3 class="h6 fw-bold"><i class="fas {{ $icon }} {{ $color }} me-2"></i>{{ $title }}</h3>
                    <ul class="ps-3 small mb-0">
                        @forelse ($brief[$key] ?? [] as $item)
                            <li class="mb-1">{{ $item }}</li>
                        @empty
                            <li class="text-muted">Nothing mentioned</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</div>