<x-layouts.app :title="$movie->title">
    @php
        $states = ['watchlist' => 'Para assistir', 'watching' => 'Assistindo', 'watched' => 'Visto'];
        $rankLabel = fn ($rank, $count) => $rank . 'º de ' . $count;
        $scoreLabel = fn ($value) => str_replace('.', ',', (string) round($value, 2));
    @endphp
    <article class="cine-detail">
        <nav class="cine-heading" aria-label="Navegação do filme">
            <a class="cine-link" wire:navigate href="{{ route('movies.index') }}"><x-cm-icon name="back"/> Todos os filmes</a>
            @auth
                <button type="button" class="cine-link" onclick="Livewire.dispatch('open-edit-movie')">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 16.6 16 3.5a2.8 2.8 0 0 1 4 4L7 20.6l-4.5.8.5-4.8ZM14 5.5l4 4"/></svg>
                    Editar filme
                </button>
            @endauth
        </nav>
        <div class="cine-feature">
            <div class="cine-cover"><x-film-art :movie="$movie" loading="eager" /></div>
            <div class="cine-meta">
                <div class="cine-data">
                    <span class="cine-state" data-status="{{ $movie->status }}">{{ $states[$movie->status] ?? 'Sem status' }}</span>
                    @if ($movie->release_date)
                        <time datetime="{{ $movie->release_date->toDateString() }}">{{ $movie->release_date->format('d/m/Y') }}</time>
                    @endif
                    @if ($movie->watched_at)
                        <span>Visto em {{ $movie->watched_at->format('d/m/Y') }}</span>
                    @endif
                </div>
                <h1>{{ $movie->title }}</h1>
                @if ($movie->director)
                    <p>Direção de <strong>{{ $movie->director }}</strong></p>
                @endif
                @if ($movie->genres)
                    <div class="cine-data">
                        @foreach ($movie->genres as $genre)
                            @if (in_array($genre, \App\Models\Movie::GENRES, true))
                                <a wire:navigate href="{{ route('movies.index', ['genre' => $genre]) }}">{{ $genre }}</a>
                            @else
                                <span>{{ $genre }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="cine-description">
                @if ($movie->description)<p>{{ $movie->description }}</p>@endif
                @if ($movie->addedBy)
                    <a class="cine-person" href="{{ route('users.show', $movie->addedBy->username) }}" wire:navigate>
                        <x-cm-avatar :user="$movie->addedBy"/> Indicação de {{ $movie->addedBy->name }}
                    </a>
                @endif
                @if ($movie->imdb_id)
                    <div class="cine-actions">
                        <a class="cine-cta" href="stremio://detail/movie/{{ $movie->imdb_id }}/{{ $movie->imdb_id }}">
                            <x-cm-icon name="tv"/> Abrir no Stremio
                        </a>
                        <a class="cine-link" href="https://web.stremio.com/#/detail/movie/{{ $movie->imdb_id }}/{{ $movie->imdb_id }}"
                           target="_blank" rel="noopener noreferrer">Stremio Web ↗</a>
                    </div>
                    <small>Requer o aplicativo instalado ou uma conta conectada no navegador.</small>
                @endif
                @foreach (['BR' => 'Brasil', 'US' => 'Estados Unidos'] as $region => $country)
                    @if (!empty($movie->streamings[$region]))
                        <div class="cine-data">
                            <span>Onde assistir · {{ $country }}</span>
                            @foreach ($movie->streamings[$region] as $service)
                                <img src="{{ $service['logo'] }}" width="32" height="32" class="rounded-md" alt="{{ $service['name'] }}" title="{{ $service['name'] }}">
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <section class="cine-reviews" id="avaliacoes">
            <header class="cine-heading">
                <h2>Avaliações <small class="rv-count">{{ $movie->reviews->count() }}</small></h2>
                @auth
                    <button class="cine-cta" type="button" onclick="document.getElementById('cine-review').showModal()">
                        {{ $userReview ? 'Editar avaliação' : 'Avaliar filme' }}
                    </button>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="cine-link">Entrar para avaliar</a>
                @endauth
            </header>
            @if ($movie->reviews->isNotEmpty())
                <div class="cine-rating">
                    <dl>
                        @foreach (['Média' => $scoreLabel($media ?? $movie->reviews->avg('rating')), 'Mediana' => $scoreLabel($mediana), 'Moda' => $moda] as $metric => $value)
                            <div><dt>{{ $metric }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    @if ($ranking !== null)
                        <div class="cine-ranks">
                            <p>Geral <strong>{{ $rankLabel($ranking, $totalRated) }}</strong></p>
                            @foreach ($genreRankings as $genre => $rank)
                                <p>{{ $genre }} <strong>{{ $rankLabel($rank, $genreTotals[$genre]) }}</strong></p>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="rv-feed" x-data="{
                    order: 'recent',
                    sort(value) {
                        this.order = value;
                        const list = this.$refs.reviews;
                        const cards = Array.from(list.children);
                        const sign = value === 'high' ? -1 : value === 'low' ? 1 : 0;
                        cards.sort((a, b) => sign * (a.dataset.grade - b.dataset.grade) || a.dataset.position - b.dataset.position);
                        cards.forEach(card => list.appendChild(card));
                    }
                }">
                    @if($movie->reviews->count() > 1)
                        <div class="rv-order" role="group" aria-label="Ordenar avaliações">
                            @foreach(['recent' => 'Recentes', 'high' => 'Maiores notas', 'low' => 'Menores notas'] as $choice => $text)
                                <button type="button" x-on:click="sort('{{ $choice }}')" :aria-pressed="order === '{{ $choice }}'">{{ $text }}</button>
                            @endforeach
                        </div>
                    @endif
                    <div class="rv-list" x-ref="reviews">
                        @foreach ($movie->reviews->sortByDesc('updated_at') as $review)
                            <x-review-card :review="$review" :author="$review->user" :movie="$movie" :position="$loop->index" />
                        @endforeach
                    </div>
                </div>
            @else
                <p class="rv-empty">Este filme ainda não tem avaliações.</p>
            @endif
        </section>
    </article>
    @auth
        <livewire:edit-movie-modal :movie="$movie" />
        <dialog id="cine-review" aria-labelledby="cine-review-title" class="cine-dialog"
                @if ($errors->any()) x-data x-init="$el.showModal()" @endif>
            <header class="cine-heading">
                <h2 id="cine-review-title">{{ $userReview ? 'Editar avaliação' : 'Avaliar filme' }}</h2>
                <button type="button" class="cine-link" onclick="this.closest('dialog').close()" aria-label="Fechar"><x-cm-icon name="close" /></button>
            </header>
            <p class="cine-muted">{{ $movie->title }}</p>
            @include('reviews.form', ['review' => $userReview])
        </dialog>
    @endauth
</x-layouts.app>
