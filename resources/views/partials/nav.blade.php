@php
    $menus = [
        ['dashboard', 'My update', 'fa-user', true],
        ['team', 'Team view', 'fa-users', \App\Models\Team::where('lead_id', auth()->id())->exists()],
        ['weekly-report', 'Weekly report', 'fa-file-alt', \App\Models\Team::where('lead_id', auth()->id())->exists()],
        ['ask', 'Ask', 'fa-comment-dots', true],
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
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-light" type="button" data-bs-toggle="dropdown" aria-label="Change theme">
                    <i class="fas fa-palette"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-3">
                    <div class="small fw-bold mb-2">Colour</div>
                    <div class="d-flex gap-2 mb-3">
                        @foreach (['indigo' => '#4f46e5', 'emerald' => '#059669', 'ocean' => '#0369a1', 'rose' => '#e11d48', 'slate' => '#334155'] as $name => $hex)
                            <button type="button" class="swatch" style="background:{{ $hex }}" data-set-color="{{ $name }}"
                                    title="{{ ucfirst($name) }}" aria-label="{{ ucfirst($name) }}"></button>
                        @endforeach
                    </div>
                    <div class="btn-group w-100">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-set-mode="light"><i class="fas fa-sun me-1"></i>Light</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-set-mode="dark"><i class="fas fa-moon me-1"></i>Dark</button>
                    </div>
                </div>
            </div>
            <form method="post" action="/logout">
                @csrf
                <button class="btn btn-sm btn-outline-light"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
            </form>
        </div>
    </div>
</nav>