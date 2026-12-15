@props(['field','label','options','filters'])
@php
    $genre = $field === 'genre';
    $value = $filters[$field] ?? array_key_first($options);
    $panel = 'catalog-options-'.$field;
    $details = [
        'title' => ['Ordem alfabética', 'M3 19 7 5l4 14M4 15h6M14 6h7l-7 12h7'],
        'media' => ['Média das avaliações', 'M3 12h18M6 9V6m6 3V3m6 6V7M6 18v-3m6 6v-6m6 3v-3'],
        'mediana' => ['Valor central das notas', 'M4 10v4m4-7v10m4-14v18m4-14v10m4-7v4'],
        'moda' => ['Nota mais frequente', 'M5 19v-4m5 4V8m5 11V4m5 15v-9'],
    ];
@endphp
<div class="cf-field cf-{{ $field }}"
     x-data="{
        open: false,
        query: '',
        matches(name) {
            const key = this.query.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
            return name.includes(key);
        },
        rows() {
            return [...this.$refs.options.querySelectorAll('a')].filter(item => this.matches(item.dataset.key));
        },
        place() {
            if (!this.open) return;
            const rect = this.$refs.toggle.getBoundingClientRect();
            const viewport = window.visualViewport;
            const top = viewport?.offsetTop ?? 0;
            const above = rect.top - top - 14;
            const below = (viewport?.height ?? innerHeight) + top - rect.bottom - 14;
            const flip = below < 260 && above > below;
            const menu = this.$refs.panel;
            menu.classList.toggle('cf-above', flip);
            menu.style.setProperty('--cf-space', Math.max(112, flip ? above : below) + 'px');
        },
        reveal(edge) {
            this.query = '';
            this.open = true;
            this.place();
            this.$nextTick(() => {
                if (!this.open) return;
                this.$refs.options.scrollTop = 0;
                const rows = this.rows();
                if (edge) return (edge > 0 ? rows[0] : rows.at(-1))?.focus();
                const selected = rows.find(item => item.hasAttribute('aria-current'));
                if (this.$refs.search) {
                    if (window.matchMedia('(pointer: fine)').matches) this.$refs.search.focus({preventScroll: true});
                    if (selected) this.$refs.options.scrollTop = selected.offsetTop - this.$refs.options.clientHeight / 2;
                } else selected?.focus({preventScroll: true});
            });
        },
        move(step) {
            if (!this.open) return this.reveal(step);
            const rows = this.rows();
            if (!rows.length) return;
            const index = rows.indexOf(document.activeElement);
            const next = index < 0 ? (step > 0 ? 0 : rows.length - 1) : (index + step + rows.length) % rows.length;
            rows[next].focus();
        },
        hide() {
            this.open = false;
            this.$refs.toggle.focus({preventScroll: true});
        },
        init() {
            this.adjust = () => this.place();
            window.visualViewport?.addEventListener('resize', this.adjust);
        },
        destroy() {
            window.visualViewport?.removeEventListener('resize', this.adjust);
        }
     }"
     @click.outside="open = false"
     @focusin.window="if (open && !$el.contains($event.target)) open = false"
     @keydown.escape.stop="if (open) hide()"
     @keydown.down.prevent="move(1)"
     @keydown.up.prevent="move(-1)"
     @resize.window="place()"
     @scroll.window.passive="place()">
    <button type="button" class="cf-trigger" x-ref="toggle"
            aria-label="{{ $label }}: {{ $options[$value] }}" aria-controls="{{ $panel }}"
            :aria-expanded="open.toString()" @click="open ? hide() : reveal()"
            @if ($value !== array_key_first($options)) data-filtered @endif>
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
            @if ($genre)
                <path d="M12 3 2 8l10 5 10-5zM2 12l10 5 10-5M2 16l10 5 10-5"/>
            @else
                <path d="M6 4v16m-4-4 4 4 4-4M11 5h10M11 10h7m-7 5h4"/>
            @endif
        </svg>
        <span>{{ $options[$value] }}</span>
        <x-cm-icon name="down" class="cf-arrow"/>
    </button>
    <div id="{{ $panel }}" x-ref="panel" class="cf-panel" role="group" aria-label="{{ $label }}"
         x-show="open" x-cloak x-transition.opacity.duration.140ms>
        @if ($genre)
            <div class="cf-search">
                <x-cm-icon name="search"/>
                <input type="search" aria-label="Buscar gênero" placeholder="Buscar gênero" x-ref="search"
                       autocomplete="off" x-model="query"
                       @input="$refs.options.scrollTop = 0"
                       @keydown.enter.prevent="if (!$event.isComposing) rows()[0]?.click()">
            </div>
        @else
            <div class="cf-caption">Ordenar por</div>
        @endif
        <div class="cf-options" x-ref="options"
             @keydown.home.prevent="rows()[0]?.focus()" @keydown.end.prevent="rows().at(-1)?.focus()">
            @foreach ($options as $code => $text)
                @php
                    $params = array_replace($filters, [$field => $code]);
                    if ($params['sort'] === 'title') unset($params['sort']);
                @endphp
                <a href="{{ route('movies.index', array_filter($params)) }}" wire:navigate
                   data-key="{{ Str::lower(Str::ascii($text)) }}" x-show="matches($el.dataset.key)"
                   @keydown.space.prevent="$el.click()" @click="open=false"
                   @if($value === $code) aria-current="true" @endif>
                    @unless ($genre)
                        <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
                            <path d="{{ $details[$code][1] }}"/>
                        </svg>
                    @endunless
                    <span>{{ $text }}@unless($genre)<small>{{ $details[$code][0] }}</small>@endunless</span>
                    @if($value === $code)<x-cm-icon name="check" class="cf-check"/>@endif
                </a>
            @endforeach
        </div>
        @if ($genre)
            <p class="cf-none" role="status" x-show="query && !rows().length">Nenhum gênero encontrado.</p>
        @endif
    </div>
</div>
