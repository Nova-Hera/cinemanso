<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
@if(\App\Support\FrontendAnalytics::enabled())
<meta name="cm-frontend" content="{{ \App\Support\Frontend::mode() }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endif
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $title ?? config('app.name', 'Cinemanso') }}">
<meta property="og:description" content="Cinemanso é uma plataforma de revisão de filmes e séries.">
<meta property="og:image" content="{{ asset('images/discord-cover_1200.jpeg') }}">
<meta property="og:url" content="{{ url()->current() }}">

<meta name="cinemanso-interface" content="gpc">
<meta name="theme-color" content="{{ \App\Support\Frontend::emperor() ? '#080b0a' : '#110f16' }}">

<title>{{ $title ?? config('app.name') }}</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
@christmas
<link href="https://fonts.bunny.net/css?family=pixelify-sans:500,700" rel="stylesheet" />
@endchristmas

@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    // Choose our opening theme once. Later, "system" leaves flux.appearance unset.
    if (!localStorage.getItem('cinemanso.theme.initialized')) {
        if (!localStorage.getItem('flux.appearance')) localStorage.setItem('flux.appearance', 'dark');
        localStorage.setItem('cinemanso.theme.initialized', '1');
    }
</script>
@if(\App\Support\Studio::active())
    <meta name="cinemanso-studio" content="local">
@endif
@fluxAppearance
@if(\App\Support\Frontend::emperor())
    <script>
        // This palette is always dark. Keep Flux's saved light/system choice intact.
        document.documentElement.classList.add('dark');
    </script>
@endif
