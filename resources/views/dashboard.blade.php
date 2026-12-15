<x-layouts.app title="Adicionados recentemente">
    @php $latest = \App\Models\Movie::latest()->take(12)->get(); @endphp
    <section class="cine-catalog">
        <header class="cine-heading">
            <h1>Adicionados recentemente</h1>
            <a class="cine-link" href="{{ route('movies.index') }}" wire:navigate>Catálogo <span aria-hidden="true">→</span></a>
        </header>
        @if ($latest->isEmpty())
            <button class="cine-cta" onclick="Livewire.dispatch('open-new-movie')">Adicionar o primeiro filme</button>
        @else
            <div class="cine-grid">
                @foreach ($latest as $movie)
                    <x-movie-card :movie="$movie" :status="$movie->status" :rating="$movie->rating" :wire-navigate="true" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
