@props([
    'movie' => null,
    'id' => null,
    'title' => null,
    'image' => null,
    'status' => null,
    'rating' => null,
    'wireNavigate' => false,
])
@php
    $film = $movie ?? ['slug' => $id, 'title' => $title, 'poster' => $image];
    $label = match ($status) {
        'watched' => 'Visto',
        'watching' => 'Assistindo',
        'watchlist' => 'Para assistir',
        default => null,
    };
@endphp
<a href="{{ route('movies.show', data_get($film, 'slug')) }}" @if ($wireNavigate) wire:navigate @endif
   {{ $attributes->class(['cine-film']) }}>
    <div class="cine-poster">
        <x-film-art :movie="$film" loading="lazy" />
        <x-christmas.snow-cap/>
        @if ($rating !== null)
            <span class="cine-score" aria-label="Nota {{ number_format((float)$rating, 1, ',', '') }}"><span aria-hidden="true">★</span> {{ number_format((float)$rating, 1, ',', '') }}</span>
        @endif
    </div>
    <h3>{{ data_get($film, 'title') }}</h3>
    <div class="cine-caption">
        @if ($movie?->release_date)<span>{{ $movie->release_date->year }}</span>@endif
        @if ($label)
            <span class="cine-state" data-status="{{ $status }}">{{ $label }}</span>
        @elseif ($movie?->director)
            <span class="truncate">{{ $movie->director }}</span>
        @endif
    </div>
</a>
