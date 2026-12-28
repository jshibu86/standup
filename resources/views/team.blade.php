@extends('layouts.app')
@section('title', 'Team view')

@section('content')
<div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Team view</h1>
        <p class="mb-0 opacity-75">{{ today()->format('l, d M Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        <div class="stat"><strong>{{ $updates->count() }}</strong><span>Received</span></div>
        <div class="stat"><strong>{{ $members->count() - $updates->count() }}</strong><span>Missing</span></div>
        <div class="stat"><strong>{{ $updates->sum(fn ($u) => count($u->blockers)) }}</strong><span>Blockers</span></div>
    </div>
</div>

@include('partials.alerts')
<a class="btn btn-outline-primary mb-3" href="/team/meeting"><i class="fas fa-play me-1"></i>Start meeting</a>
<form method="post" action="/team/suggest" class="mb-3">
    @csrf
    <button class="btn btn-brand"><i class="fas fa-magic me-1"></i>Get team suggestions</button>
</form>

@if ($advice)
    <div class="card mb-4"><div class="card-body"><div class="row g-3">
        @foreach (['discuss' => 'Discuss first', 'actions' => 'Suggested actions', 'follow_up' => 'Ask the team', 'risks' => 'Risks'] as $key => $title)
            <div class="col-md-6">
                <h2 class="h6 fw-bold">{{ $title }}</h2>
                <ul class="small mb-0">
                    @forelse ($advice[$key] as $item)
                        <li>{{ $item }}</li>
                    @empty
                        <li class="text-muted">Nothing for now</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div></div></div>
@endif
@include('partials.team-map', ['members' => $members])
<div class="row g-4">
    @foreach ($members as $member)
        @php $update = $updates->get($member->id); @endphp
        <div class="col-lg-6">
            <div class="card team-card h-100"><div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="avatar">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</span>
                    <h2 class="h5 mb-0 me-auto">{{ $member->name }}</h2>
                    <span class="badge rounded-pill {{ ! $update ? 'bg-danger' : ($update->confirmed_at ? 'bg-success' : 'bg-warning text-dark') }}">
                        {{ ! $update ? 'Missing' : ($update->confirmed_at ? 'Confirmed' : 'Draft') }}
                    </span>
                </div>
                @if ($update)
                    @foreach (['blockers' => 'Blockers', 'done' => 'Done', 'pending' => 'Pending', 'plan' => "Today's plan"] as $field => $title)
                        @if ($update->$field)
                            <h3 class="h6 fw-bold mt-3 mb-1 {{ $field === 'blockers' ? 'text-danger' : '' }}">{{ $title }}</h3>
                            <ul class="small mb-0">
                                @foreach ($update->$field as $item) <li>{{ $item }}</li> @endforeach
                            </ul>
                        @endif
                    @endforeach
                @else
                    <p class="text-muted mb-0">No update received yet.</p>
                @endif
                @include('partials.git-map', ['user' => $member, 'open' => false])
            </div></div>
        </div>
    @endforeach
</div>
@endsection