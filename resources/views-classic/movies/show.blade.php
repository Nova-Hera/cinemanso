<x-layouts.app :title="$movie->title">
    <div class="flex flex-col gap-8">

        <div class="flex flex-col sm:flex-row gap-6 sm:gap-10 items-start">

            <div class="w-full sm:w-32 shrink-0 wrap-anywhere">
                <div style="width:8rem; height:12rem; overflow:hidden; border:1px solid rgb(255 255 255)"
                    class="mx-auto dark:border-zinc-700">
                    <x-film-art :movie="$movie" class="h-full w-full object-cover" loading="eager" />
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400">DIRETOR</dt>
                        <dd class="text-zinc-800 dark:text-zinc-200">{{ $movie->director ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400">LANÇAMENTO</dt>
                        <dd class="text-zinc-800 dark:text-zinc-200">
                            {{ $movie->release_date ? $movie->release_date->format('d/m/Y') : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400">ASSISTIDO EM
                        </dt>
                        <dd class="text-zinc-800 dark:text-zinc-200">
                            {{ $movie->watched_at ? $movie->watched_at->format('d/m/Y') : '—' }}</dd>
                    </div>
                    @if ($movie->genres)
                    <div>
                        <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400">GÊNEROS</dt>
                        <dd class="text-zinc-800 dark:text-zinc-200">
                            @foreach ($movie->genres as $genre)
                                @if (in_array($genre, \App\Models\Movie::GENRES, true))
                                    <a wire:navigate class="hover:underline" href="{{ route('movies.index', ['genre' => $genre]) }}">{{ $genre }}</a>{{ $loop->last ? '' : ', ' }}
                                @else
                                    {{ $genre }}{{ $loop->last ? '' : ', ' }}
                                @endif
                            @endforeach
                        </dd>
                    </div>
                    @endif
                    @if ($movie->description)
                    <div class="pt-1">
                        <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400">SINOPSE</dt>
                        <dd class="text-zinc-700 dark:text-zinc-300 leading-relaxed mt-1">{{ $movie->description }}</dd>
                    </div>
                    @endif
                </dl>

                @if(!empty($movie->streamings['BR']))
                <div class="mt-6 border-t border-zinc-200 dark:border-zinc-700 pt-4">
                    <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400 mb-2">ONDE ASSISTIR
                        (BR)</dt>
                    <div class="flex gap-2 flex-wrap">
                        @foreach($movie->streamings['BR'] as $streaming)
                        <img src="{{ $streaming['logo'] }}" alt="{{ $streaming['name'] }}"
                            title="{{ $streaming['name'] }}" class="w-8 h-8 rounded-md shadow-sm">
                        @endforeach
                    </div>
                </div>
                @endif

                @if(!empty($movie->streamings['US']))
                <div class="mt-4">
                    <dt class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400 mb-2">ONDE ASSISTIR
                        (US)</dt>
                    <div class="flex gap-2 flex-wrap">
                        @foreach($movie->streamings['US'] as $streaming)
                        <img src="{{ $streaming['logo'] }}" alt="{{ $streaming['name'] }}"
                            title="{{ $streaming['name'] }}" class="w-8 h-8 rounded-md shadow-sm">
                        @endforeach
                    </div>
                </div>
                @endif

                @if($movie->imdb_id)
                <div
                    class="mt-8 p-4 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900/50">
                    <h3
                        class="text-sm font-bold text-zinc-800 dark:text-zinc-100 mb-3 flex items-center gap-2 leading-tight">
                        <svg class="w-5 h-5 shrink-0" style="color:rgb(23,221,98)" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z" />
                        </svg>
                        <span>Reproduzir no Stremio</span>
                    </h3>

                    <div class="flex flex-col gap-2.5">
                        <a href="stremio://detail/movie/{{ $movie->imdb_id }}/{{ $movie->imdb_id }}"
                            class="w-full flex justify-center items-center px-3 py-2 rounded-xl text-black text-sm font-semibold transition-all"
                            style="background:rgb(23,221,98);" onmouseover="this.style.background='rgb(0,123,24)';this.style.color='#fff'" onmouseout="this.style.background='rgb(23,221,98)';this.style.color='#000'">
                            Abrir no App
                        </a>

                        <a href="https://web.stremio.com/#/detail/movie/{{ $movie->imdb_id }}/{{ $movie->imdb_id }}"
                            target="_blank" rel="noopener noreferrer"
                            class="w-full flex justify-center items-center px-3 py-2 rounded-xl border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-300 text-sm font-semibold text-center transition-all"
                            onmouseover="this.style.borderColor='rgb(0,123,24)';this.style.color='rgb(23,221,98)'" onmouseout="this.style.borderColor='';this.style.color=''">
                            Assistir Web ↗
                        </a>
                    </div>

                    <p class="mt-3 text-[11px] leading-tight text-zinc-500 dark:text-zinc-400">
                        * Requer app instalado ou conta logada no Web Player.
                    </p>
                </div>
                @endif
            </div>

            <div class="w-full sm:flex-1 min-w-0 flex flex-col gap-6 wrap-anywhere">

                @php
                $medalColor = fn ($r) => $r == 1 ? 'color:rgb(190,160,0)' : ($r == 2 ? 'color:rgb(192,192,192)' : ($r ==
                3 ? 'color:rgb(184,115,51)' : null));
                $statusBadge = match ($movie->status) {
                'watched' => ['label' => 'Visto', 'style' => 'background:rgb(23,221,98);color:#000'],
                'watching' => ['label' => 'Assistindo', 'style' => 'background:rgb(217,119,6);color:#fff'],
                default => ['label' => 'Watchlist', 'style' => 'background:rgb(82,82,91);color:#fff'],
                };
                @endphp
                <div class="flex flex-col gap-1">
                    <div class="flex items-center gap-4 flex-wrap">
                        <h1 class="text-3xl font-black leading-tight tracking-tight" style="color:rgb(23,221,98);">
                            {{ $movie->title }}</h1>
                        <span
                            style="{{ $statusBadge['style'] }}; border-radius:9999px; padding:0.2rem 0.6rem; font-size:0.75rem; font-weight:600; flex-shrink:0;">
                            {{ $statusBadge['label'] }}
                        </span>

                        @auth
                        <div class="ml-auto flex-shrink-0">
                            <flux:button size="sm" icon="pencil-square" variant="ghost" inset
                                aria-label="Editar filme" onclick="Livewire.dispatch('open-edit-movie')" />
                        </div>
                        @endauth
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if ($ranking !== null && $movie->reviews->isNotEmpty())
                        <div class="text-base text-zinc-500 dark:text-zinc-400 flex-shrink-0">
                            Ranqueado
                            @if ($medalColor($ranking))
                            <span class="font-bold"
                                style="{{ $medalColor($ranking) }}">#{{ $ranking }}/{{ $totalRated }}</span>
                            @else
                            <span>#{{ $ranking }}/{{ $totalRated }}</span>
                            @endif
                        </div>
                        @else
                        <div class="text-sm text-zinc-400 dark:text-zinc-500 flex-shrink-0">Sem ranking</div>
                        @endif

                        @if ($movie->addedBy)
                        <a href="{{ route('users.show', ['user' => $movie->addedBy->username]) }}"
                            title="Adicionado por {{ $movie->addedBy->name }}" class="ml-auto flex-shrink-0">
                            <x-cm-avatar :user="$movie->addedBy" class="h-7 w-7 rounded-full text-xs font-semibold" />
                        </a>
                        @endif
                    </div>
                    @if (!empty($genreRankings) && $movie->reviews->isNotEmpty())
                    <div class="text-sm text-zinc-500 dark:text-zinc-400 flex flex-wrap gap-x-2 gap-y-0.5">
                        @foreach ($genreRankings as $g => $rank)
                        <span>Em {{ $g }}:
                            @if ($medalColor($rank))
                            <span class="font-bold"
                                style="{{ $medalColor($rank) }}">#{{ $rank }}/{{ $genreTotals[$g] }}</span>
                            @else
                            <span>#{{ $rank }}/{{ $genreTotals[$g] }}</span>
                            @endif
                        </span>
                        @if (!$loop->last)<span class="text-zinc-300 dark:text-zinc-600">·</span>@endif
                        @endforeach
                    </div>
                    @endif
                </div>
                @if ($movie->reviews->isNotEmpty())
                <div style="display:flex; flex-wrap:wrap; gap:0.75rem; justify-content:space-between; padding:1rem 0; border-bottom:1px solid rgb(228 228 231);"
                    class="dark:border-zinc-700">
                    <div class="text-center">
                        <div class="text-4xl font-bold tabular-nums" style="color:rgb(23,221,98)">
                            {{ rtrim(rtrim(number_format($mediana, 2, '.', ''), '0'), '.') }}
                        </div>
                        <div class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400 mt-1">MEDIANA
                        </div>
                    </div>
                    <div class="text-center">
                        <div class="text-4xl font-bold tabular-nums" style="color:rgb(23,221,98)">
                            {{ rtrim(rtrim(number_format($media ?? $movie->reviews->avg('rating'), 2, '.', ''), '0'), '.') }}
                        </div>
                        <div class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400 mt-1">MÉDIA
                        </div>
                    </div>
                    <div class="text-center">
                        <div class="text-4xl font-bold tabular-nums" style="color:rgb(23,221,98)">
                            {{ $moda }}
                        </div>
                        <div class="text-xs font-semibold tracking-wide text-zinc-500 dark:text-zinc-400 mt-1">MODA
                        </div>
                    </div>
                </div>
                @else
                <div style="padding:1rem 0; border-bottom:1px solid rgb(228 228 231);" class="dark:border-zinc-700">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Ainda sem avaliações.</p>
                </div>
                @endif

                <div id="avaliacoes" class="flex items-center gap-4 flex-wrap">
                    @auth
                    <flux:button onclick="document.getElementById('classic-review').showModal()"
                        style="{{ $userReview ? '' : 'background:rgb(0,123,24);color:#fff;border:none' }}"
                        class="hover:opacity-90 transition-opacity">
                        {{ $userReview ? 'Editar review' : 'Nova review' }}
                    </flux:button>

                    <dialog id="classic-review" aria-labelledby="classic-review-title"
                        class="m-auto w-full max-w-md rounded-xl border border-zinc-200 dark:border-zinc-700
                               bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 shadow-xl backdrop:bg-black/50"
                        style="max-height:90vh; overflow-y:auto;" x-data x-on:click.self="$el.close()"
                        @if ($errors->any()) x-init="$el.showModal()" @endif>
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 id="classic-review-title" class="text-lg font-semibold">{{ $userReview ? 'Editar review' : 'Escrever review' }}</h3>
                                <flux:button size="sm" icon="x-mark" variant="ghost" inset aria-label="Fechar"
                                    onclick="this.closest('dialog').close()" />
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-6"
                                action="{{ $userReview ? route('reviews.update', $userReview->id) : route('reviews.store') }}">
                                @csrf
                                @if ($userReview)
                                    @method('PUT')
                                @else
                                    <input type="hidden" name="movie_id" value="{{ $movie->id }}">
                                @endif
                                <flux:input type="number" name="rating" max="10" min="0" step="0.1" label="Nota"
                                    placeholder="8.5" :value="old('rating', $userReview?->rating)" required />
                                <x-review-editor name="content" :value="old('content', $userReview?->content) ?? ''"
                                    label="Review" :required="true" :existing-image="$userReview?->image_path" />
                                @if ($errors->any())
                                    <div role="alert" class="text-sm text-red-500">
                                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                                    </div>
                                @endif
                                <flux:button type="submit" variant="primary" class="w-full"
                                    style="background:rgb(0,123,24);color:#fff;border:none">
                                    {{ $userReview ? 'Salvar' : 'Publicar' }}
                                </flux:button>
                            </form>
                        </div>
                    </dialog>

                    <livewire:edit-movie-modal :movie="$movie" />
                    @else
                    <a href="{{ route('login') }}" wire:navigate class="text-sm font-semibold text-green-700 dark:text-green-400 hover:underline">Entrar para avaliar</a>
                    @endauth
                </div>

                @if ($movie->reviews->isNotEmpty())
                <div class="flex flex-col gap-3">
                    @foreach ($movie->reviews as $review)
                    <div id="review-{{ $review->user->username }}" class="scroll-mt-24 rounded-lg border border-zinc-200 dark:border-zinc-700
                                bg-white dark:bg-zinc-900 p-4 border-l-4" style="border-left-color:rgb(0,123,24)">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <x-cm-avatar :user="$review->user" class="h-7 w-7 rounded-full text-xs font-semibold shrink-0" />
                                <span class="font-semibold text-sm"><a
                                        href="{{route('users.show',['user'=>$review->user->username])}}">{{ $review->user->name }}</a></span>
                            </div>
                            <span class="text-sm font-bold tabular-nums" style="color:rgb(23,221,98)">
                                ★ {{ number_format($review->rating, 1) }}
                            </span>
                        </div>
                        <x-rich-text :text="$review->content" />
                        <x-review-image :path="$review->image_path" />
                    </div>
                    @endforeach
                </div>
                @endif

            </div>
        </div>

    </div>
</x-layouts.app>
