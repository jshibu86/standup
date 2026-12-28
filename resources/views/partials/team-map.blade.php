@php
    $github = app(\App\Services\GitHubService::class);
    $commits = $members
        ->flatMap(fn ($m) => $github->activity($m)->map(fn ($c) => [...$c, 'name' => $m->name]))
        ->unique('url')->sortByDesc('at')->values();
    $byDay = $commits->groupBy(fn ($c) => $c['at']->toDateString());
    $max = max(1, $byDay->map->count()->max() ?? 1);
@endphp

<details class="card mb-4 team-acc">
    <summary class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 fw-bold mb-0"><i class="fab fa-github me-2"></i>Team map</h2>
        <span class="text-muted small">
            {{ $commits->count() }} commits · {{ $commits->unique('name')->count() }} contributors · 14 days
            <i class="fas fa-chevron-down acc-arrow ms-2"></i>
        </span>
    </summary>

    <div class="card-body git-box team-git pt-0">

        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($commits->countBy('name') as $name => $total)
                <span class="badge rounded-pill bg-light text-dark">{{ $name }}: {{ $total }}</span>
            @endforeach
        </div>

        <div class="git-map">
            @foreach (range(13, 0) as $back)
                @php
                    $day = today()->subDays($back);
                    $count = $byDay->get($day->toDateString())?->count() ?? 0;
                    $level = $count === 0 ? 0 : (int) ceil($count / $max * 3);
                    $label = $day->format('D, d M').': '.$count.' commits';
                @endphp
                <div class="text-center">
                    <button type="button" class="git-cell l{{ $level }}" data-day="{{ $day->toDateString() }}"
                            title="{{ $label }}" aria-label="{{ $label }}" aria-pressed="false">{{ $count ?: '' }}</button>
                    <small class="text-muted">{{ $day->format('d') }}</small>
                </div>
            @endforeach
        </div>

        <details class="mt-3" open>
            <summary class="small fw-semibold">Team timeline</summary>
            <div class="git-line mt-2">
                @foreach ($byDay as $date => $items)
                    <div class="git-group" data-day="{{ $date }}">
                        <div class="git-day">{{ \Carbon\Carbon::parse($date)->format('D, d M') }} · {{ $items->count() }}</div>
                        @foreach ($items as $c)
                            <div class="git-item">
                                <strong class="me-1">{{ $c['name'] }}</strong>
                                <a href="{{ $c['url'] }}" target="_blank" rel="noopener">{{ $c['title'] }}</a>
                                <div class="small text-muted">{{ $c['repo'] }} · {{ $c['at']->format('h:i A') }}</div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <p class="git-empty small text-muted mb-0" @if ($commits->isNotEmpty()) hidden @endif>No commits to show.</p>
            </div>
        </details>
    </div>
</details>