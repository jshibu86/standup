@extends('layouts.app')
@section('title', 'Teams')

@section('content')
<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Teams</h1>
        <p class="mb-0 opacity-75">Create teams, add members and choose a lead.</p>
    </div>
    <div class="d-flex gap-2">
        <div class="stat"><strong>{{ $teams->count() }}</strong><span>Teams</span></div>
        <div class="stat"><strong>{{ $teams->sum(fn ($t) => $t->members->count()) }}</strong><span>Members</span></div>
        <div class="stat"><strong>{{ $teams->whereNull('lead_id')->count() }}</strong><span>No lead</span></div>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-times-circle me-2"></i>{{ $errors->first() }}</div>
@endif

<form method="post" action="/admin/teams" class="card card-body mb-4">
    @csrf
    <div class="input-group">
        <span class="input-group-text bg-white"><i class="fas fa-layer-group text-muted"></i></span>
        <input class="form-control" name="name" placeholder="New team name" required>
        <button class="btn btn-brand px-4"><i class="fas fa-plus me-1"></i>Create team</button>
    </div>
</form>

<div class="row g-4">
    @forelse ($teams as $team)
        <div class="col-lg-6">
            <div class="card team-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h2 class="h5 mb-1">{{ $team->name }}</h2>
                            <small class="text-muted">{{ $team->members->count() }} {{ Str::plural('member', $team->members->count()) }}</small>
                        </div>
                        @if ($team->lead)
                            <span class="badge rounded-pill lead-badge"><i class="fas fa-crown me-1"></i>{{ $team->lead->name }}</span>
                        @else
                            <span class="badge rounded-pill bg-light text-danger">No lead yet</span>
                        @endif
                    </div>

                    @forelse ($team->members->sortByDesc(fn ($m) => $m->id === $team->lead_id) as $member)
                        @php $isLead = $member->id === $team->lead_id; @endphp
                        <div class="member {{ $isLead ? 'is-lead' : '' }}">
                            <span class="avatar">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
                            <div class="me-auto text-truncate">
                                <div class="fw-semibold text-truncate">{{ $member->name }}</div>
                                <div class="small text-muted text-truncate">{{ $member->email }}</div>
                            </div>

                            @if ($isLead)
                                <span class="small fw-semibold text-success">Lead</span>
                            @else
                                <form method="post" action="/admin/teams/{{ $team->id }}/lead">
                                    @csrf
                                    <input type="hidden" name="lead_id" value="{{ $member->id }}">
                                    <button class="icon-btn" title="Make lead" aria-label="Make lead"><i class="fas fa-star"></i></button>
                                </form>
                            @endif

                            <form method="post" action="/admin/teams/{{ $team->id }}/members/{{ $member->id }}"
                                  onsubmit="return confirm('Remove this member from the team?')">
                                @csrf @method('delete')
                                <button class="icon-btn danger" title="Remove" aria-label="Remove"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted text-center py-3 mb-0">No members yet. Add one below.</p>
                    @endforelse
                    <form method="post" action="/admin/teams/{{ $team->id }}/repositories" class="input-group mt-3">
                        @csrf
                        <input class="form-control" name="repositories" placeholder="owner/repo, owner/repo2"
                            value="{{ implode(', ', $team->repositories ?? []) }}">
                        <button class="btn btn-outline-primary">Save repos</button>
                    </form>

                    @foreach ($team->members as $member)
                        <form method="post" action="/admin/users/{{ $member->id }}/github" class="input-group input-group-sm mt-2">
                            @csrf
                            <span class="input-group-text">{{ $member->name }}</span>
                            <input class="form-control" name="github_username" placeholder="GitHub username" value="{{ $member->github_username }}">
                            <button class="btn btn-outline-secondary">Save</button>
                        </form>
                    @endforeach
                </div>

                <div class="card-footer bg-transparent">
                    <form method="post" action="/admin/teams/{{ $team->id }}/members" class="row g-2">
                        @csrf
                        <div class="col-sm-4"><input class="form-control" name="name" placeholder="Name" required></div>
                        <div class="col-sm-5"><input class="form-control" type="email" name="email" placeholder="Gmail address" required></div>
                        <div class="col-sm-3 d-grid"><button class="btn btn-brand"><i class="fas fa-user-plus me-1"></i>Add</button></div>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center text-muted py-5">
            <i class="fas fa-users fa-3x mb-3"></i>
            <p>No teams yet. Create your first team above.</p>
        </div>
    @endforelse
</div>
@endsection