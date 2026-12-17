@props(['review', 'movie', 'author', 'profile' => false, 'position' => 0])
@php
    $permalink = route('movies.show', $movie->slug).'#review-'.rawurlencode($author->username);
    $own = auth()->id() === $author->id;
    $date = $review->updated_at ?? $review->created_at;
    $edited = $review->created_at && $date->gt($review->created_at);
    $grade = number_format((float) $review->rating, 1, ',', '');
    $hasText = trim((string) $review->content) !== '';
@endphp
<article @class(['rv-card', 'rv-profile' => $profile, 'rv-mine' => $own])
         data-review-card data-position="{{ $position }}" data-grade="{{ (float) $review->rating }}"
         @unless ($profile) id="review-{{ $author->username }}" @endunless
         aria-label="Avaliação de {{ $author->name }} para {{ $movie->title }}">
    @if($profile)
        <a class="rv-poster" href="{{ $permalink }}" aria-label="Ler a avaliação de {{ $movie->title }} na ficha do filme">
            <x-film-art :movie="$movie" alt="" />
        </a>
    @endif
    <div class="rv-column">
        <header class="rv-head">
            @unless($profile)
                <a wire:navigate href="{{ route('users.show', $author->username) }}" aria-label="Perfil de {{ $author->name }}" class="rv-photo">
                    <x-cm-avatar :user="$author" />
                </a>
            @endunless
            <div class="rv-identity">
                <div class="rv-byline">
                    @if($profile)
                        <h2><a href="{{ $permalink }}">{{ $movie->title }}</a></h2>
                    @else
                        <h3><a wire:navigate href="{{ route('users.show', $author->username) }}">{{ $author->name }}</a></h3>
                        @if($own)<span class="rv-self">Você</span>@endif
                    @endif
                </div>
                <div class="rv-meta">
                    @if($date)
                        <time datetime="{{ $date->toAtomString() }}" title="{{ $date->copy()->timezone('America/Sao_Paulo')->format('d/m/Y · H:i') }}">
                            {{ $edited ? 'Editada em ' : '' }}{{ $date->copy()->timezone('America/Sao_Paulo')->locale('pt_BR')->isoFormat('D MMM YYYY') }}
                        </time>
                    @endif
                    @if($profile)
                        <a href="{{ $permalink }}">Ver na ficha ↗</a>
                    @else
                        <a class="rv-permalink" href="{{ $permalink }}" aria-label="Link da avaliação de {{ $author->name }}" title="Link desta avaliação">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="m9 15 6-6m-4-2 2.6-2.6a4.25 4.25 0 1 1 6 6L17 13m-4 4-2.6 2.6a4.25 4.25 0 1 1-6-6L7 11"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </div>
            <div class="rv-ticket" aria-label="Nota {{ $grade }} de 10" role="img">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                    <path d="M12 1.7 15.2 8l7 1-5.1 5 1.2 7-6.3-3.3L5.7 21l1.2-7-5.1-5 7-1z"/>
                </svg>
                <strong>{{ $grade }}</strong><span>/10</span>
            </div>
        </header>
        @if ($hasText)
            <div class="rv-reading" x-data="{
                    open: false, long: false, observer: null,
                    init() {
                        this.open = this.$root.closest('article').matches(':target');
                        const measure = () => {
                            const el = this.$refs.copy;
                            this.long = el.scrollHeight > parseFloat(getComputedStyle(el).lineHeight) * 8 + 2;
                        };
                        this.observer = new ResizeObserver(measure);
                        this.$nextTick(() => { if (this.$refs.copy) this.observer.observe(this.$refs.copy) });
                    },
                    destroy() { this.observer?.disconnect() },
                    toggle() {
                        this.open = !this.open;
                        if (!this.open && this.$el.getBoundingClientRect().top < 0)
                            this.$el.closest('article').scrollIntoView({block:'start'});
                    }
                 }" x-on:hashchange.window="if ($el.closest('article').matches(':target')) open = true">
                <div id="review-text-{{ $review->id }}" class="rv-copy" :class="{ 'rv-cut': long && !open }">
                    <div x-ref="copy"><x-rich-text :text="$review->content" /></div>
                </div>
                <button type="button" class="rv-read" x-cloak x-show="long" :aria-expanded="open"
                        aria-controls="review-text-{{ $review->id }}" x-on:click="toggle()">
                    <span x-text="open ? 'Mostrar menos' : 'Ler mais'">Ler mais</span>
                    <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
                </button>
            </div>
        @elseif (!$review->image_path)
            <p class="rv-quiet">Apenas a nota</p>
        @endif
        @if ($review->image_path)
            @php($image = \App\Support\Studio::asset($review->image_path))
            <div class="rv-still" x-data>
                <button type="button" class="rv-thumbnail" aria-haspopup="dialog" x-on:click="$refs.lightbox.showModal()" aria-label="Ampliar imagem da avaliação de {{ $author->name }}">
                    <img loading="lazy" decoding="async" src="{{ $image }}" alt="Imagem anexada à avaliação">
                    <svg width="30" height="30" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6"/></svg>
                </button>
                <dialog class="rv-lightbox" x-ref="lightbox" aria-label="Imagem de {{ $author->name }} para {{ $movie->title }}" x-on:click.self="$el.close()">
                    <img loading="lazy" src="{{ $image }}" alt="Imagem anexada à avaliação de {{ $movie->title }}">
                    <form method="dialog"><button aria-label="Fechar imagem" autofocus><x-cm-icon name="close"/></button></form>
                </dialog>
            </div>
        @endif
    </div>
</article>
