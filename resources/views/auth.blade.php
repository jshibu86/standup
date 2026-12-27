<!doctype html>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>StandUp</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link href="{{ asset('css/standup.css') }}" rel="stylesheet">
<body class="d-flex align-items-center justify-content-center min-vh-100">
<div class="card text-center p-4 m-3" style="max-width:380px">
    <i class="fas fa-users fa-3x mb-3 text-primary"></i>
    <h1 class="h4">StandUp</h1>
    @if ($connect)
        <p class="text-muted">One time only: connect Gmail so we can read your work update mails.</p>
        <a class="btn btn-brand" href="/auth/google/connect"><i class="fas fa-envelope me-2"></i>Connect Gmail</a>
    @else
        <p class="text-muted">Sign in to see your daily update.</p>
        <a class="btn btn-brand" href="/auth/google"><i class="fab fa-google me-2"></i>Sign in with Google</a>
    @endif
</div>
</body>