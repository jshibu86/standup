@if (session('status'))
    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-times-circle me-2"></i>{{ $errors->first() }}</div>
@endif

@foreach (\App\Models\ActionItem::where('user_id', auth()->id())->whereNull('done_at')->get() as $action)
    <form method="post" action="/action-items/{{ $action->id }}" class="card card-body flex-row justify-content-between align-items-center mb-2">
        @csrf @method('patch')
        <span><i class="fas fa-thumbtack text-warning me-2"></i>{{ $action->text }} {{ $action->due_date?->format('(d M)') }}</span>
        <button class="btn btn-sm btn-outline-success">Done</button>
    </form>
@endforeach