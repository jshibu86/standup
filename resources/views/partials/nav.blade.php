@php
    $menus = [
        ['dashboard', 'My update', 'fa-user', true],
        ['team', 'Team view', 'fa-users', \App\Models\Team::where('lead_id', auth()->id())->exists()],
        ['admin', 'Admin', 'fa-cog', auth()->user()->hasRole('admin')],
        ['settings', 'Settings', 'fa-sliders-h', auth()->user()->hasRole('admin')],
    ];
@endphp
<nav class="navbar navbar-dark topbar">
    <div class="container">
        <a class="navbar-brand" href="/dashboard">
            @if ($siteLogo)
                <img src="{{ asset($siteLogo) }}" alt="{{ $siteName }}" class="brand-logo">
            @else
                <i class="fas fa-users me-2"></i>{{ $siteName }}
            @endif
        </a>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @foreach ($menus as [$path, $label, $icon, $visible])
                @if ($visible)
                    @php $active = request()->is($path, $path.'/*'); @endphp
                    <a class="menu-link {{ $active ? 'active' : '' }}" href="/{{ $path }}"
                       @if ($active) aria-current="page" @endif>
                        <i class="fas {{ $icon }} me-1"></i>{{ $label }}
                    </a>
                @endif
            @endforeach
            <form method="post" action="/logout">
                @csrf
                <button class="btn btn-sm btn-outline-light"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
            </form>
        </div>
    </div>
</nav>