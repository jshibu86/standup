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
    <div id="loader" role="status" aria-label="Loading">
        <div class="loader-bar"></div>
        <div class="orbit">
            <span class="orbit-ring"></span>
            <span class="orbit-core">
                @if ($siteIcon)
                    <img src="{{ asset($siteIcon) }}" alt="">
                @else
                    <i class="fas fa-users"></i>
                @endif
            </span>
        </div>
        <div class="loader-name">{{ $siteName }}</div>
        <div class="loader-dots"><i></i><i></i><i></i></div>
    </div>
    <noscript><style>#loader { display: none; }</style></noscript>
    @hasSection('hideNav')
    @else
        @include('partials.nav')
    @endif

    <main class="@yield('mainClass', 'container py-4')">
        @yield('content')
    </main>
    <script>
        (function () {
            const loader = document.getElementById('loader');
            const show = () => loader.classList.remove('hide');
            const hide = () => loader.classList.add('hide');

            window.addEventListener('load', hide);
            window.addEventListener('pageshow', hide); // browser Back button

            window.addEventListener('submit', e => { if (!e.defaultPrevented) show(); });

            window.addEventListener('click', e => {
                const link = e.target.closest('a[href]');
                if (!link || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                if (link.target || link.hasAttribute('download') || link.getAttribute('href').startsWith('#')) return;
                show();
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>