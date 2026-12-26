@php
    $meta = [
        'done'     => ['Done', 'fa-check-circle', 'What did you finish?'],
        'pending'  => ['Pending', 'fa-hourglass-half', 'What is still open?'],
        'blockers' => ['Blockers', 'fa-exclamation-triangle', 'What is stopping you? Leave empty if nothing.'],
        'plan'     => ["Today's plan", 'fa-bullseye', 'What will you work on today?'],
    ];
    $confirmed = (bool) $update?->confirmed_at;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My update | StandUp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/standup.css') }}" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark topbar">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-users me-2"></i>StandUp</span>
        <span class="text-white small"><i class="fas fa-user-circle me-1"></i>{{ auth()->user()->name }}</span>
    </div>
</nav>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">My update</h1>
            <span class="text-muted"><i class="far fa-calendar-alt me-1"></i>{{ today()->format('l, d M Y') }}</span>
            @if ($confirmed)
                <span class="badge bg-success ms-2"><i class="fas fa-check me-1"></i>Confirmed {{ $update->confirmed_at->format('h:i A') }}</span>
            @elseif ($update)
                <span class="badge bg-warning text-dark ms-2"><i class="fas fa-pen me-1"></i>Draft</span>
            @else
                <span class="badge bg-secondary ms-2">Not generated</span>
            @endif
        </div>

        <form method="post" action="{{ route('update.generate') }}" id="generateForm">
            @csrf
            <button class="btn btn-brand" @disabled($confirmed)>
                <i class="fas fa-magic me-1"></i>Generate from mail
            </button>
        </form>
    </div>

    @if (session('status'))
        <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger"><i class="fas fa-times-circle me-2"></i>{{ $errors->first() }}</div>
    @endif
    @if ($update?->brief)
        @include('partials.brief', ['brief' => $update->brief])
    @endif
    <div class="row g-4">
        <div class="col-lg-8">
            @if ($update)
                <form method="post" action="{{ route('update.confirm') }}">
                    @csrf
                    <div class="row g-3">
                        @foreach ($fields as $field)
                            <div class="col-md-6">
                                <div class="card field-card field-{{ $field }} h-100">
                                    <div class="card-body">
                                        <label class="form-label fw-bold d-flex justify-content-between" for="{{ $field }}">
                                            <span><i class="fas {{ $meta[$field][1] }} field-icon me-2"></i>{{ $meta[$field][0] }}</span>
                                            <span class="badge bg-light text-dark">{{ count($update->$field) }}</span>
                                        </label>
                                        <textarea class="form-control" id="{{ $field }}" name="{{ $field }}"
                                            placeholder="{{ $meta[$field][2] }}">{{ old($field, implode("\n", $update->$field)) }}</textarea>
                                        <div class="form-text">One point per line.</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-grid d-md-flex justify-content-md-end mt-3">
                        <button class="btn btn-success btn-lg">
                            <i class="fas fa-check-double me-2"></i>{{ $confirmed ? 'Save changes' : 'Confirm update' }}
                        </button>
                    </div>
                </form>
            @else
                <div class="card text-center p-5">
                    <i class="far fa-envelope-open fa-3x text-muted mb-3"></i>
                    <h2 class="h5">No update yet for today</h2>
                    <p class="text-muted mb-0">Send your work update mail, then click <strong>Generate from mail</strong>.</p>
                </div>
            @endif
        </div>

        <aside class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3"><i class="fas fa-route me-2"></i>How it works</h2>
                    @foreach ([
                        'Send a mail with the subject "work update".',
                        'Click Generate from mail.',
                        'Check each box and correct any mistakes.',
                        'Confirm before the meeting.',
                    ] as $step)
                        <div class="d-flex gap-2 mb-2">
                            <span class="step-no">{{ $loop->iteration }}</span>
                            <span class="small">{{ $step }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h6 fw-bold"><i class="fas fa-lightbulb me-2 text-warning"></i>Sample mail</h2>
                    <pre class="sample p-3 mb-2">Done: Login page
Pending: Report export
Blocker: Waiting for API key
Today: Test the export</pre>
                    <p class="small text-muted mb-0">Short, clear points give better summaries.</p>
                </div>
            </div>

            <div class="card">
                <div class="card-body small">
                    <h2 class="h6 fw-bold"><i class="fas fa-shield-alt me-2 text-success"></i>Good to know</h2>
                    <ul class="ps-3 mb-0">
                        <li>The latest matching sent mail from the last 3 days is used.</li>
                        <li>AI can make mistakes, so always check before confirming.</li>
                        <li>Generating again replaces an unconfirmed draft.</li>
                        <li>Don't put passwords or keys in your mail.</li>
                    </ul>
                </div>
            </div>
        </aside>
    </div>
</main>

<script>
    document.getElementById('generateForm').addEventListener('submit', function () {
        const button = this.querySelector('button');
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Reading your mail...';
    });
</script>
</body>
</html>