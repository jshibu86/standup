<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5 fw-bold"><i class="fas fa-comments me-2 text-primary"></i>Your meeting brief</h2>
        @if (! empty($brief['summary']))
            <p class="member is-lead">{{ implode(' ', $brief['summary']) }}</p>
        @endif
        <div class="row g-3">
            @foreach (['speak' => 'Say this', 'prepare' => 'Prepare', 'scheduled' => 'Due', 'contact' => 'Contact'] as $key => $title)
                <div class="col-md-6">
                    <h3 class="h6 fw-bold">{{ $title }}</h3>
                    <ul class="small mb-0">
                        @forelse ($brief[$key] ?? [] as $item)
                            <li>{{ $item }}</li>
                        @empty
                            <li class="text-muted">Nothing mentioned</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</div>