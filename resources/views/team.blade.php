<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team view | StandUp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/standup.css') }}" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark topbar">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-users me-2"></i>StandUp</span>
        <a class="text-white small" href="/dashboard"><i class="fas fa-user me-1"></i>My update</a>
    </div>
</nav>

<main class="container py-4">
    <h1 class="h3">Team view</h1>
    <p class="text-muted">
        {{ today()->format('l, d M Y') }} &middot;
        {{ $updates->count() }} of {{ $members->count() }} updates received
    </p>
    <form method="post" action="/team/suggest" class="mb-3">
        @csrf
        <button class="btn btn-brand"><i class="fas fa-magic me-1"></i>Get team suggestions</button>
    </form>

    @if ($advice)
        <div class="card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    @foreach ([
                        'discuss' => ['Discuss first', 'fa-comments text-primary'],
                        'actions' => ['Suggested actions', 'fa-tools text-success'],
                        'follow_up' => ['Ask the team', 'fa-question-circle text-warning'],
                        'risks' => ['Risks', 'fa-exclamation-triangle text-danger'],
                    ] as $key => [$title, $icon])
                        <div class="col-md-6">
                            <h2 class="h6 fw-bold"><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h2>
                            <ul class="small mb-0">
                                @forelse ($advice[$key] as $item)
                                    <li>{{ $item }}</li>
                                @empty
                                    <li class="text-muted">Nothing for now</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
    <div class="row g-3">
        @foreach ($members as $member)
            @php $update = $updates->get($member->id); @endphp
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <h2 class="h5 mb-0"><i class="fas fa-user-circle me-2"></i>{{ $member->name }}</h2>
                            @if (! $update)
                                <span class="badge bg-danger align-self-start">Missing</span>
                            @elseif (! $update->confirmed_at)
                                <span class="badge bg-warning text-dark align-self-start">Draft</span>
                            @else
                                <span class="badge bg-success align-self-start">Confirmed</span>
                            @endif
                        </div>

                        @if ($update)
                            @foreach ([
                                'blockers' => ['Blockers', 'fa-exclamation-triangle text-danger'],
                                'done' => ['Done', 'fa-check-circle text-success'],
                                'pending' => ['Pending', 'fa-hourglass-half text-warning'],
                                'plan' => ["Today's plan", 'fa-bullseye text-primary'],
                            ] as $field => [$title, $icon])
                                @if ($update->$field)
                                    <h3 class="h6 fw-bold mt-3 mb-1"><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h3>
                                    <ul class="small mb-0">
                                        @foreach ($update->$field as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endforeach
                        @else
                            <p class="text-muted mb-0">No update received yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</main>
</body>
</html>