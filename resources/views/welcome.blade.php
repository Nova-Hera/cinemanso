<x-layouts.app title="Início">
    @php
        $spotlight = $featured ? collect([$featured])->concat($next)->concat($movies)->unique('id')->take(3)->values() : collect();
        $destinations = $spotlight->map(fn ($film) => route('movies.show', $film->slug))->all();
        $shelves = [
            ['Assistindo agora', $playing->count() === 1 ? collect() : $playing, 'watching'],
            ['Para assistir', $next, 'watchlist'],
            ['Já assistidos', $movies->where('status', 'watched')->sortByDesc('watched_at'), 'watched'],
            ['Outros filmes', $movies->whereNotIn('status', ['watchlist', 'watching', 'watched']), null],
        ];
    @endphp
    <div class="cine-home">
        <section aria-label="Destaques" class="cine-hero"
                 @if ($featured)
                     x-data="{
                         selected: 0,
                         previewTap: false,
                         destinations: @js($destinations),
                         move(event, step) {
                             const links = [...event.currentTarget.querySelectorAll('a')];
                             const current = links.indexOf(event.target);
                             if (current !== -1) links[(current + step + links.length) % links.length].focus();
                         }
                     }"
                 @endif>
            <div class="cine-intro">
                @if ($featured)
                    {{-- The panels share a grid cell. The tallest determines the space reserved for all. --}}
                    <div class="cine-panels" aria-live="polite" aria-atomic="true">
                        @foreach ($spotlight as $film)
                            <div class="cine-panel" id="spot-{{ $film->id }}"
                                 aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                                 :aria-hidden="String(selected !== {{ $loop->index }})">
                                <p class="cine-kicker">{{ match ($film->status) {
                                    'watching' => 'Em sessão',
                                    'watchlist' => 'Na fila do clube',
                                    'watched' => 'Já assistido',
                                    default => 'Destaque do clube',
                                } }}</p>
                                <h1>{{ $film->title }}</h1>
                                @if ($film->director || $film->release_date || $film->genres)
                                    <p class="cine-data">{{ collect([$film->release_date?->year, $film->director, ...($film->genres ?? [])])->filter()->implode('  ·  ') }}</p>
                                @endif
                                @if ($film->description)
                                    <p class="cine-summary">{{ $film->description }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="cine-kicker">Sessão de estreia</p>
                    <h1>O que vamos assistir?</h1>
                    <p class="cine-summary">Adicione as primeiras indicações do grupo para começar a sessão.</p>
                @endif
                <div class="cine-actions">
                    @if ($featured)
                        <a class="cine-cta" wire:navigate href="{{ route('movies.show', $featured->slug) }}"
                           :href="destinations[selected]">Ver filme <span aria-hidden="true">→</span></a>
                    @else
                        @auth
                            <button type="button" onclick="Livewire.dispatch('open-new-movie')" class="cine-cta">Adicionar filme</button>
                        @else
                            <a class="cine-cta" href="{{ route('login') }}" wire:navigate>Entrar</a>
                        @endauth
                    @endif
                    <a class="cine-cta cine-soft" wire:navigate href="{{ route('wheel') }}">
                        <x-cm-icon name="wheel" />
                        Abrir roleta
                    </a>
                </div>
            </div>
            @if ($featured)
                <div class="cine-fan cine-spot" role="group" aria-label="Cartazes em destaque"
                     @keydown.left.prevent="move($event, -1)" @keydown.right.prevent="move($event, 1)">
                    {{-- Keep DOM order left to right so arrow keys and Tab follow the posters. --}}
                    @foreach ([1, 0, 2] as $index)
                        @continue(!isset($spotlight[$index]))
                        @php $film = $spotlight[$index]; @endphp
                        <a href="{{ route('movies.show', $film->slug) }}" aria-label="Ver {{ $film->title }}"
                           data-slot="{{ $index }}" aria-controls="spot-{{ $film->id }}"
                           aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                           :aria-current="String(selected === {{ $index }})"
                           @pointerenter="if ($event.pointerType !== 'touch') selected = {{ $index }}"
                           @pointerdown="previewTap = $event.pointerType === 'touch' && selected !== {{ $index }}"
                           @pointercancel="previewTap = false"
                           @focus="selected = {{ $index }}"
                           @click="if (previewTap && $event.detail !== 0) $event.preventDefault(); selected = {{ $index }}; previewTap = false">
                            <span class="cine-sleeve"><x-film-art :movie="$film" loading="eager" /></span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($recentItems->isNotEmpty())
            <nav aria-label="Acessados recentemente" class="cine-recent">
                <span>Recentes</span>
                @foreach ($recentItems as $recent)
                    @if ($recent['type'] === 'movie')
                        <a wire:navigate href="{{ route('movies.show', $recent['model']->slug) }}">{{ $recent['model']->title }}</a>
                    @else
                        <a wire:navigate href="{{ route('users.show', $recent['model']->username) }}">{{ $recent['model']->name }}</a>
                    @endif
                @endforeach
            </nav>
        @endif

        @foreach ($shelves as [$heading, $shelf, $status])
            @if ($shelf->isNotEmpty())
                <section class="cine-shelf">
                    <header class="cine-heading">
                        <h2>{{ $heading }} <small>{{ $shelf->count() }}</small></h2>
                        <a wire:navigate class="cine-link" href="{{ route('movies.index', ['status' => $status]) }}">Ver todos <span aria-hidden="true">→</span></a>
                    </header>
                    <div class="cine-grid cine-strip">
                        @foreach ($shelf->take(6) as $movie)
                            <x-movie-card :movie="$movie" :rating="$movie->rating" :wire-navigate="true" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        @if ($users->isNotEmpty())
            <section class="cine-shelf">
                <header class="cine-heading"><h2>Pessoas do clube <small>{{ $users->count() }}</small></h2></header>
                <div class="cine-members">
                    @foreach ($users as $person)
                        <a href="{{ route('users.show', $person->username) }}" wire:navigate class="cine-person">
                            <x-cm-avatar :user="$person" /> <strong>{{ $person->name }}</strong>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
