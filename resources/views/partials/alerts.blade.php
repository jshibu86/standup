@if (session('status'))
    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-times-circle me-2"></i>{{ $errors->first() }}</div>
@endif