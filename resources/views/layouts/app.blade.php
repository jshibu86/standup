<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | {{ $siteName }}</title>
    @if ($siteIcon) <link rel="icon" href="{{ asset($siteIcon) }}"> @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/standup.css') }}" rel="stylesheet">
</head>
<body>
    @hasSection('hideNav')
    @else
        @include('partials.nav')
    @endif

    <main class="@yield('mainClass', 'container py-4')">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>