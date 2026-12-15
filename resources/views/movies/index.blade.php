<x-layouts.app title="Filmes">
    @php
        $tabs = ['' => 'Todos', 'watchlist' => 'Para assistir', 'watching' => 'Assistindo', 'watched' => 'Vistos'];
        $sorts = ['title' => 'Título (A–Z)', 'media' => 'Média', 'mediana' => 'Mediana', 'moda' => 'Moda'];
        $genres = ['' => 'Todos os gêneros', ...array_combine(\App\Models\Movie::GENRES, \App\Models\Movie::GENRES)];
        $currentStatus = is_string($currentStatus) && isset($tabs[$currentStatus]) ? $currentStatus : '';
        $currentGenre = is_string($currentGenre) && isset($genres[$currentGenre]) ? $currentGenre : '';
        $currentSort = is_string($currentSort) && isset($sorts[$currentSort]) ? $currentSort : 'title';
        $filters = ['status' => $currentStatus, 'genre' => $currentGenre, 'sort' => $currentSort];
        $filtered = $currentStatus || $currentGenre;
    @endphp
    <section class="cine-catalog">
        <header class="cine-heading">
            <h1>Filmes <small>{{ $movies->count() }}</small></h1>
            @auth <a class="cine-link" wire:navigate href="{{ route('wheel') }}"><x-cm-icon name="wheel"/> Abrir roleta</a> @endauth
        </header>
        <div class="cine-toolbar">
            <nav aria-label="Estado do filme">
                @foreach ($tabs as $code => $label)
                    <a wire:navigate href="{{ route('movies.index', array_filter(['status' => $code, 'genre' => $currentGenre, 'sort' => $currentSort === 'title' ? null : $currentSort])) }}"
                       @if (($currentStatus ?: '') === $code) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="cf-cluster" x-data x-cloak>
                <x-catalog-filter field="genre" label="Gênero" :options="$genres" :filters="$filters" />
                <x-catalog-filter field="sort" label="Ordenar por" :options="$sorts" :filters="$filters" />
            </div>
            <noscript>
                <form method="GET" action="{{ route('movies.index') }}">
                    @if ($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus }}">@endif
                    <select name="genre" aria-label="Gênero">
                        @foreach ($genres as $code => $label)
                            <option value="{{ $code }}" @selected($currentGenre === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="sort" aria-label="Ordenar por">
                        @foreach ($sorts as $code => $label)
                            <option value="{{ $code }}" @selected($currentSort === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit">Aplicar</button>
                </form>
            </noscript>
        </div>
        @if ($movies->isEmpty())
            <div class="cine-empty">
                @if ($filtered)
                    <h2>Nenhum filme com esses filtros.</h2>
                    <a class="cine-link" wire:navigate href="{{ route('movies.index') }}">Limpar filtros</a>
                @else
                    <h2>Ainda não há filmes no catálogo.</h2>
                    @guest<a class="cine-link" wire:navigate href="{{ route('login') }}">Entre para adicionar filmes</a>@endguest
                @endif
            </div>
        @else
            <div class="cine-grid">
                @foreach ($movies as $movie)
                    @php
                        $scores = $movie->reviews->pluck('rating');
                        $display = $scores->isEmpty() ? null : match ($currentSort) {
                            'mediana' => $scores->median(),
                            'moda' => $movie->modalRatings()[0],
                            default => $scores->avg(),
                        };
                    @endphp
                    <x-movie-card :movie="$movie" :status="$movie->status" :rating="$display" :wire-navigate="true" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
