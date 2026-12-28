@php
    $menus = [
        ['dashboard', 'My update', 'fa-user', true],
        ['team', 'Team view', 'fa-users', \App\Models\Team::where('lead_id', auth()->id())->exists()],
        ['blockers', 'Blockers', 'fa-exclamation-triangle', true],
        ['weekly-report', 'Weekly report', 'fa-file-alt', \App\Models\Team::where('lead_id', auth()->id())->exists()],
        ['ask', 'Ask', 'fa-comment-dots', true],
        ['admin', 'Admin', 'fa-cog', auth()->user()->hasRole('admin')],
        ['settings', 'Settings', 'fa-sliders-h', auth()->user()->hasRole('admin')],
    ];
@endphp
<div class="mobile-bar d-lg-none">
    <button class="btn text-white" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Open menu">
        <i class="fas fa-bars"></i>
    </button>
    <strong class="text-white">{{ $siteName }}</strong>
</div>

<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main menu">
    <div class="side-inner">
        <a class="side-brand" href="/dashboard">
            @if ($siteLogo)
                <img src="{{ asset($siteLogo) }}" alt="{{ $siteName }}" class="brand-logo full">
            @else
                <span class="full text-white fw-bold">{{ $siteName }}</span>
            @endif
            @if ($siteIcon) <img src="{{ asset($siteIcon) }}" alt="" class="mini-logo"> @endif
        </a>

        <nav class="side-menu">
            @foreach ($menus as [$path, $label, $icon, $visible])
                @if ($visible)
                    @php $active = request()->is($path, $path.'/*'); @endphp
                    <a class="menu-link {{ $active ? 'active' : '' }}" href="/{{ $path }}" title="{{ $label }}"
                       @if ($active) aria-current="page" @endif>
                        <i class="fas {{ $icon }} fa-fw"></i><span class="label">{{ $label }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="side-foot">
            <div class="dropup">
                <button class="menu-link" type="button" data-bs-toggle="dropdown" title="Theme">
                    <i class="fas fa-palette fa-fw"></i><span class="label">Theme</span>
                </button>
                <div class="dropdown-menu p-3">
                    <div class="d-flex gap-2 mb-3">
                        @foreach (['indigo' => '#4f46e5', 'emerald' => '#059669', 'ocean' => '#0369a1', 'rose' => '#e11d48', 'slate' => '#334155'] as $name => $hex)
                            <button type="button" class="swatch" style="background:{{ $hex }}" data-set-color="{{ $name }}" aria-label="{{ ucfirst($name) }}"></button>
                        @endforeach
                    </div>
                    <div class="btn-group w-100">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-set-mode="light">Light</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-set-mode="dark">Dark</button>
                    </div>
                </div>
            </div>
            <button class="menu-link d-none d-lg-flex" type="button" title="Collapse or expand"
                    onclick="localStorage.setItem('mini', document.documentElement.classList.toggle('mini') ? 1 : 0)">
                <i class="fas fa-angle-double-left fa-fw"></i><span class="label">Collapse</span>
            </button>
            <form method="post" action="/logout">
                @csrf
                <button class="menu-link" title="Logout"><i class="fas fa-sign-out-alt fa-fw"></i><span class="label">Logout</span></button>
            </form>
        </div>
    </div>
</aside>