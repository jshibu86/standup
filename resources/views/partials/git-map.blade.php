@php
    $commits = app(\App\Services\GitHubService::class)->activity($user);
    $byDay = $commits->groupBy(fn ($c) => $c['at']->toDateString());
@endphp

@if ($user->github_username)
    <div class="git-box mt-3">
        <div class="d-flex justify-content-between small mb-2">
            <strong><i class="fab fa-github me-1"></i>{{ $user->github_username }}</strong>
            <span class="text-muted">{{ $commits->count() }} commits · 14 days</span>
        </div>

        <div class="git-map">
            @foreach (range(13, 0) as $back)
                @php
                    $day = today()->subDays($back);
                    $count = $byDay->get($day->toDateString())?->count() ?? 0;
                    $level = $count === 0 ? 0 : ($count <= 2 ? 1 : ($count <= 5 ? 2 : 3));
                    $label = $day->format('D, d M').': '.$count.' commits';
                @endphp
                <div class="text-center">
                    <button type="button" class="git-cell l{{ $level }}" data-day="{{ $day->toDateString() }}"
                            title="{{ $label }}" aria-label="{{ $label }}" aria-pressed="false">{{ $count ?: '' }}</button>
                    <small class="text-muted">{{ $day->format('d') }}</small>
                </div>
            @endforeach
        </div>

        <details class="mt-2" @if ($open) open @endif>
            <summary class="small fw-semibold">Commit timeline</summary>
            <div class="git-line mt-2">
                @foreach ($byDay as $date => $items)
                    <div class="git-group" data-day="{{ $date }}">
                        <div class="git-day">{{ \Carbon\Carbon::parse($date)->format('D, d M') }}</div>
                        @foreach ($items as $c)
                            <div class="git-item">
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
@endif

@once
    @push('scripts')
    <script>
        document.addEventListener('click', e => {
            const cell = e.target.closest('button.git-cell');
            if (!cell) return;

            const box = cell.closest('.git-box');
            const selected = cell.getAttribute('aria-pressed') !== 'true';
            box.querySelectorAll('button.git-cell').forEach(c => c.setAttribute('aria-pressed', 'false'));
            cell.setAttribute('aria-pressed', selected);

            let shown = 0;
            box.querySelectorAll('.git-group').forEach(group => {
                group.hidden = selected && group.dataset.day !== cell.dataset.day;
                if (!group.hidden) shown++;
            });

            box.querySelector('.git-empty').hidden = shown > 0;
            box.querySelector('details').open = true;
            box.querySelector('.git-line').scrollTop = 0;
        });
    </script>
    @endpush
@endonce