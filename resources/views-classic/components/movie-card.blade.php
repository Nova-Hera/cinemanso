@props([
    'movie'        => null,
    'id'           => null,
    'title'        => null,
    'image'        => null,
    'status'       => null,
    'rating'       => null,
    'wireNavigate' => false,
])

@php
    $film = $movie ?? ['slug' => $id, 'title' => $title, 'poster' => $image];

    $badge = match ($status) {
        'watched'   => ['label' => 'Visto',      'style' => 'background:rgb(23,221,98);color:#000'],
        'watching'  => ['label' => 'Assistindo', 'style' => 'background:rgb(217,119,6);color:#fff'],
        'watchlist' => ['label' => 'Watchlist',  'style' => 'background:rgb(82,82,91);color:#fff'],
        default     => null,
    };

    $ratingColor = null;
    if ($rating !== null) {
        $r = (float)$rating;
        if ($r <= 5) {
            $t = $r / 5;
            $ratingColor = sprintf('rgb(%d,%d,%d)',
                (int)(239 + $t * (234 - 239)),
                (int)(68  + $t * (115 - 68)),
                (int)(68  + $t * (8   - 68)));
        } else {
            $t = ($r - 5) / 5;
            $ratingColor = sprintf('rgb(%d,%d,%d)',
                (int)(234 + $t * (23  - 234)),
                (int)(115 + $t * (221 - 115)),
                (int)(8   + $t * (98  - 8)));
        }
    }

    // no natal a faixa de neve ocupa o topo do card, então nota e status descem um pouco
    $badgeTop = \App\Support\ChristmasTheme::active() ? '1.125rem' : '0.5rem';
@endphp

<a href="{{ route('movies.show', ['movie' => data_get($film, 'slug')]) }}"
   @if($wireNavigate) wire:navigate @endif
   class="group block">
    <div style="position:relative; aspect-ratio:2/3; overflow:hidden; border-radius:0.75rem; border:1px solid rgb(228,228,231); transition:all 200ms ease;"
         class="dark:border-zinc-700 group-hover:shadow-lg group-hover:scale-[1.02]">

        <x-film-art :movie="$film" alt="" class="absolute inset-0 h-full w-full object-cover" />

        <x-christmas.snow-cap />

        @if ($ratingColor)
            <span style="position:absolute; top:{{ $badgeTop }}; left:0.5rem; border-radius:9999px; padding:0.125rem 0.45rem; font-size:0.72rem; font-weight:700; background:{{ $ratingColor }}; color:#000;">
                {{ number_format((float)$rating, 1) }}
            </span>
        @endif

        @if ($badge)
            <span style="position:absolute; top:{{ $badgeTop }}; right:0.5rem; border-radius:9999px; padding:0.125rem 0.5rem; font-size:0.75rem; font-weight:600; {{ $badge['style'] }}">
                {{ $badge['label'] }}
            </span>
        @endif

        <div class="classic-caption" style="position:absolute; bottom:0; left:0; width:100%; background:linear-gradient(to top, rgba(0,0,0,0.8), transparent); padding:0.75rem;">
            <h3 style="color:#fff; font-size:0.875rem; font-weight:600; line-height:1.25; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;">{{ data_get($film, 'title') }}</h3>
        </div>
    </div>
</a>
