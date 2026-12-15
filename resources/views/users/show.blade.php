<x-layouts.app :title="$user->name">
    @php
        $reviews = $user->reviews->filter(fn ($review) => $review->movie)->sortByDesc('created_at');
        $sections = [
            'reviews' => ['label' => 'Avaliações', 'rows' => $reviews, 'stats' => $reviewStats, 'empty' => 'Ainda não há avaliações.'],
            'movies' => ['label' => 'Filmes adicionados', 'rows' => $addedMovies, 'stats' => $movieStats, 'empty' => 'Nenhum filme adicionado ainda.'],
        ];
    @endphp
    <section class="cm-diary" x-data="{ section: @js($reviews->isEmpty() && $addedMovies->isNotEmpty() ? 'movies' : 'reviews') }">
        <header>
            <div class="cm-banner">
                @if ($user->banner)
                    <img src="{{ \App\Support\Studio::asset($user->banner) }}" alt="">
                @else
                    <x-auth-panorama />
                @endif
            </div>
            <div class="cm-identity">
                <x-cm-avatar :user="$user" class="cm-portrait" />
                <div>
                    <h1>{{ $user->name }}</h1>
                    <p>{{ '@'.$user->username }}</p>
                </div>
                @if (auth()->id() === $user->id)
                    <a class="cm-flat-button" href="{{ route('settings.profile') }}" wire:navigate>Editar perfil</a>
                @endif
            </div>
        </header>
        <div class="cm-switcher" role="group" aria-label="Atividade">
            @foreach ($sections as $key => $entry)
                <button type="button" x-on:click="section = '{{ $key }}'" x-bind:aria-pressed="section === '{{ $key }}'" aria-controls="cm-{{ $key }}">
                    {{ $entry['label'] }} <span>{{ $entry['rows']->count() }}</span>
                </button>
            @endforeach
        </div>
        @foreach ($sections as $key => $entry)
            <div id="cm-{{ $key }}" x-show="section === '{{ $key }}'" x-cloak>
                @if ($entry['stats']['media'] !== null)
                    <dl class="cm-numbers">
                        @foreach (['media' => 'Média', 'mediana' => 'Mediana', 'moda' => 'Moda'] as $stat => $label)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ str_replace('.', ',', (string) $entry['stats'][$stat]) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
                <div class="cm-journal">
                    @forelse ($entry['rows'] as $item)
                        @php($movie = $key === 'reviews' ? $item->movie : $item)
                        <article>
                            <a href="{{ route('movies.show', $movie->slug) }}" wire:navigate class="cm-journal__poster" aria-label="{{ $movie->title }}">
                                <x-film-art :movie="$movie" />
                            </a>
                            <div>
                                <header>
                                    <h2><a href="{{ route('movies.show', $movie->slug) }}" wire:navigate>{{ $movie->title }}</a></h2>
                                    @if ($item->rating !== null)
                                        <strong><span aria-hidden="true">★</span> {{ number_format($item->rating, 1, ',', '') }}</strong>
                                    @endif
                                </header>
                                @if ($item->created_at)
                                    <time datetime="{{ $item->created_at->toDateString() }}">{{ $item->created_at->format('d/m/Y') }}</time>
                                @endif
                                @if ($key === 'reviews')
                                    <div class="cm-journal__content">
                                        <x-rich-text :text="$item->content" />
                                        <x-review-image :path="$item->image_path" />
                                    </div>
                                @elseif ($movie->description)
                                    <p>{{ $movie->description }}</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="cm-quiet">
                            <p>{{ $entry['empty'] }}</p>
                            <a href="{{ route('movies.index') }}" wire:navigate>Explorar filmes →</a>
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </section>
</x-layouts.app>
