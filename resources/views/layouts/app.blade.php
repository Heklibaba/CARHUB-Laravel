<!doctype html>
<html lang="hu" data-type="software" data-theme="graphite" data-radius="soft" data-buttons="solid" data-motion="full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Saját autók, tuningtervek és buildnapló egy helyen. Tervezd meg és kövesd az autód építését a CARHUB-ban.">
    <meta name="theme-color" content="#171d24">
    <meta property="og:title" content="CARHUB – Saját garázs és tuningműhely">
    <meta property="og:description" content="Autók, alkatrészek és mentett összeállítások a saját garázsodban.">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('assets/images/hero-road.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CARHUB – Saját garázs és tuningműhely')</title>
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600&family=Figtree:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/motion/motion.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    <script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),1200);</script>
    <script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}" defer></script>
</head>
<body>
    @include('partials.header')
    <main id="main">
        @if(session('status'))<div class="wrap flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="wrap error-summary" role="alert"><strong>A mentéshez javítsd a jelzett mezőket.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    @include('partials.footer')
    <script type="module" src="{{ asset('assets/motion/motion.js') }}"></script>
    <script type="module" src="{{ asset('assets/moments/moments.js') }}"></script>
</body>
</html>
