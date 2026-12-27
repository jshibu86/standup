<nav class="navbar navbar-dark topbar">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-users me-2"></i>StandUp</span>
        <div class="d-flex flex-wrap gap-3 align-items-center small">
            <a class="text-white" href="/dashboard"><i class="fas fa-user me-1"></i>My update</a>
            @if (\App\Models\Team::where('lead_id', auth()->id())->exists())
                <a class="text-white" href="/team"><i class="fas fa-users me-1"></i>Team view</a>
            @endif
            @if (auth()->user()->hasRole('admin'))
                <a class="text-white" href="/admin"><i class="fas fa-cog me-1"></i>Admin</a>
            @endif
            <form method="post" action="/logout">
                @csrf
                <button class="btn btn-sm btn-outline-light"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
            </form>
        </div>
    </div>
</nav>