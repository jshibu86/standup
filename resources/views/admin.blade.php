<!doctype html>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin | StandUp</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link href="{{ asset('css/standup.css') }}" rel="stylesheet">
<body>
@include('partials.nav')
<main class="container py-4">
    @if (session('status')) <div class="alert alert-info">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <form method="post" action="/admin/teams" class="input-group mb-4">
        @csrf
        <input class="form-control" name="name" placeholder="New team name" required>
        <button class="btn btn-brand"><i class="fas fa-plus me-1"></i>Create team</button>
    </form>

    @foreach ($teams as $team)
        <div class="card mb-3"><div class="card-body">
            <h2 class="h5">{{ $team->name }}
                <span class="badge bg-success">Lead: {{ $team->lead?->name ?? 'Not assigned' }}</span></h2>

            @foreach ($team->members as $member)
                <div class="d-flex gap-2 align-items-center border-bottom py-2">
                    <span class="me-auto">{{ $member->name }} <small class="text-muted">{{ $member->email }}</small></span>
                    <form method="post" action="/admin/teams/{{ $team->id }}/lead">
                        @csrf
                        <input type="hidden" name="lead_id" value="{{ $member->id }}">
                        <button class="btn btn-sm btn-outline-success"><i class="fas fa-star me-1"></i>Make lead</button>
                    </form>
                    <form method="post" action="/admin/teams/{{ $team->id }}/members/{{ $member->id }}">
                        @csrf @method('delete')
                        <button class="btn btn-sm btn-outline-danger" title="Remove"><i class="fas fa-times"></i></button>
                    </form>
                </div>
            @endforeach

            <form method="post" action="/admin/teams/{{ $team->id }}/members" class="row g-2 mt-2">
                @csrf
                <div class="col-md-4"><input class="form-control" name="name" placeholder="Name" required></div>
                <div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Gmail address" required></div>
                <div class="col-md-2 d-grid"><button class="btn btn-brand">Add</button></div>
            </form>
        </div></div>
    @endforeach
</main>
</body>