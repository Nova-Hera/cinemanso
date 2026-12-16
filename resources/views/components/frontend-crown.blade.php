@php
    $gpc = \App\Support\Frontend::gpc();
    $label = $gpc ? 'Voltar ao Cinemanso clássico' : "Experimentar Gem-Prime's Cut (frontend de teste)";
@endphp
{{-- Plain link, no wire:navigate: switching frontends needs a full page load. --}}
<a href="{{ route('frontend.switch', $gpc ? 'classic' : 'gpc') }}"
   class="frontend-crown {{ $gpc ? 'is-active' : '' }}" title="{{ $label }}" aria-label="{{ $label }}">
    <img src="{{ asset('images/gpc-crown.png') }}" alt="" width="28" height="28">
</a>
<style>
    .frontend-crown {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 0.5rem;
        transition: transform 120ms ease, background-color 120ms ease, filter 120ms ease;
    }
    .frontend-crown img {
        width: 1.75rem;
        height: 1.75rem;
        image-rendering: pixelated;
    }
    .frontend-crown:hover {
        transform: translateY(-1px) scale(1.08);
        background-color: rgb(255 255 255 / 0.08);
    }
    .frontend-crown:focus-visible {
        outline: 2px solid #ffb000;
        outline-offset: 2px;
    }
    .frontend-crown.is-active img {
        filter: drop-shadow(0 0 6px rgb(255 176 0 / 0.6));
    }
</style>
