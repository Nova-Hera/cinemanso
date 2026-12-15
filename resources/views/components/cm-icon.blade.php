@props(['name'])
@php
    $paths = [
        'home' => 'M3 10 12 3l9 7v10H15v-7H9v7H3Z',
        'film' => 'M3 4h18v16H3z M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4M7 12h10',
        'wheel' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM12 2v7m0 6v7M3.4 7l6 3.5m5.2 3 6 3.5M3.4 17l6-3.5m5.2-3 6-3.5',
        'tv' => 'M4 4h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V6q0-2 2-2ZM8 21h8M10 8l5 3-5 3Z',
        'plus' => 'M12 4v16M4 12h16',
        'search' => 'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0ZM16 16l5 5',
        'down' => 'm6 9 6 6 6-6',
        'next' => 'm9 6 6 6-6 6',
        'close' => 'M5 5l14 14M5 19 19 5',
        'help' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM9 9a3 3 0 1 1 4 3c-1 .5-1 1-1 2M12 17h.01',
        'sound' => 'M3 9h4l5-4v14l-5-4H3ZM16 9q3 3 0 6M19 6q6 6 0 12',
        'mute' => 'M3 9h4l5-4v14l-5-4H3ZM16 10l5 5m0-5-5 5',
        'history' => 'M3 4v6h6M3 10a9 9 0 1 1 1 7M12 7v5l4 2',
        'check' => 'm4 12 5 5L20 6',
        'dev' => 'm7 7-5 5 5 5m10-10 5 5-5 5M14 4l-4 16',
        'users' => 'M15 8a3.5 3.5 0 1 1-7 0 3.5 3.5 0 1 1 7 0M4 20a7 6 0 0 1 15 0M18 5q5 3 0 6m1 3q4 2 3 6',
        'list' => 'M8 5h13M8 12h13M8 19h13M3 5h.1M3 12h.1M3 19h.1',
        'shuffle' => 'M3 6h2c7 0 7 12 14 12h2m-3-3 3 3-3 3M3 18h2q3 0 5-3M14 9q2-3 5-3h2l-3-3m3 3-3 3',
        'back' => 'M20 12H4m7-7-7 7 7 7',
    ];
@endphp
<svg {{ $attributes }} aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $paths[$name] }}"/></svg>
