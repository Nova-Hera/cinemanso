<div class="flex flex-col items-center gap-6 pb-8"
     x-data="{
        rotation: 0,
        spinning: false,
        showResult: false,
        animatedDrawId: null,
        spinTo(detail) {
            if (!detail || detail.targetAngle == null) return;
            // Dedup: the same draw can reach us from up to three sources
            // (local dispatch, websocket echo, poll fallback) — animate only once.
            if (detail.drawId != null && detail.drawId === this.animatedDrawId) return;
            this.animatedDrawId = detail.drawId ?? this.animatedDrawId;
            this.showResult = false;
            this.spinning = true;
            const angle   = detail.targetAngle;
            const current = ((this.rotation % 360) + 360) % 360;
            const target  = (((360 - angle) % 360) + 360) % 360;
            const delta   = (((target - current) % 360) + 360) % 360;
            this.rotation += (5 * 360) + delta;
            setTimeout(() => {
                // no natal o efeito sintetizado substitui o spin.mp3
                if (@js(\App\Support\ChristmasTheme::active()) && window.playXmasJingle) {
                    window.playXmasJingle();
                    return;
                }
                const audio = new Audio(`{{ asset('storage/spin.mp3') }}`);
                audio.play().catch(() => {});
            }, 8000);
            setTimeout(() => { this.showResult = true; this.spinning = false; }, 10000);
        },
        muted: localStorage.getItem('wheelMusicMuted') === '1',
        musicReady: true,
        initMusic() {
            const music = this.$refs.xmasMusic;
            if (!music) return;
            music.volume = 0.15;
            music.muted = this.muted;
            // o navegador bloqueia som antes da primeira interação: tenta já e de novo no primeiro clique ou tecla
            const start = () => { if (music.isConnected && !this.muted) music.play().catch(() => {}); };
            music.play().catch(() => {
                document.addEventListener('pointerdown', start, { once: true });
                document.addEventListener('keydown', start, { once: true });
            });
        },
        toggleMute() {
            this.muted = !this.muted;
            localStorage.setItem('wheelMusicMuted', this.muted ? '1' : '0');
            const music = this.$refs.xmasMusic;
            if (!music) return;
            music.muted = this.muted;
            if (!this.muted) music.play().catch(() => {});
        }
     }"
     x-init="rotation = @js($initRotation); showResult = @js($initShowResult); animatedDrawId = @js($initShowResult ? $drawId : null); initMusic();"
     @wheel-spin.window="spinTo($event.detail)"
     wire:poll.3000ms.keep-alive="poll">

    @christmas
    {{-- música de natal em volume baixo; o arquivo fica no storage público, como o spin.mp3 --}}
    <audio x-ref="xmasMusic" src="{{ asset('storage/caramelldansen-christmas.mp3') }}" loop preload="auto"
           x-on:error="musicReady = false" wire:ignore></audio>
    @endchristmas

    <div class="w-full flex items-center justify-between">
        <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold tracking-tight">Roleta de Filmes</h1>
            @christmas
            <button type="button" x-show="musicReady" x-cloak x-on:click="toggleMute()"
                    x-bind:aria-pressed="muted.toString()"
                    x-bind:aria-label="muted ? 'Ligar a música' : 'Silenciar a música'"
                    x-bind:title="muted ? 'Ligar a música' : 'Silenciar a música'"
                    class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-200/60 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100">
                <svg x-show="!muted" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>
                <svg x-show="muted" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 9.75 19.5 12m0 0 2.25 2.25M19.5 12l2.25-2.25M19.5 12l-2.25 2.25m-10.5-6 4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>
            </button>
            @endchristmas
        </div>
        <div class="flex flex-col items-end gap-1.5">
            <span class="text-sm" style="color:{{ $readyCount >= $presentCount && $presentCount >= 2 ? 'rgb(23,221,98)' : 'rgb(161,161,170)' }}">
                {{ $readyCount }}/{{ $presentCount }} prontos
            </span>
            @if (!empty($presentUsers))
                <div class="flex items-center gap-1.5">
                    @foreach ($presentUsers as $u)
                        <div title="{{ $u['name'] }}"
                             class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 ring-2 @if($u['ready']) ring-green-500 @else ring-zinc-600 @endif"
                             style="background:rgb(39,39,42); color:#fff;">
                            <img src="{{ asset('storage/' . ($u['picture'] ?: 'default-profile.png')) }}"
                                 alt="{{ $u['name'] }}"
                                 class="w-full h-full rounded-full object-cover" />
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if (empty($segments))
        <div class="flex flex-col items-center justify-center py-24 gap-3 text-zinc-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-zinc-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-lg">Nenhum filme na watchlist ainda.</p>
        </div>
    @else
        <div class="flex flex-col items-center gap-4 w-full max-w-lg">

            <svg id="wheel-svg" viewBox="0 0 400 400"
                 style="width:100%; max-width:500px; display:block; filter:drop-shadow(0 4px 24px rgba(0,0,0,0.4));">

                <g id="wheel-group"
                   :style="`transform-origin:200px 200px; transform:rotate(${rotation}deg); transition:${spinning ? 'transform 10s cubic-bezier(0.17,0.67,0.12,0.99)' : 'none'};`">
                    @foreach ($segments as $seg)
                        <path d="{{ $seg['path'] }}"
                              fill="{{ $seg['color'] }}"
                              stroke="rgba(0,0,0,0.25)"
                              stroke-width="1.5" />
                        @if ($seg['showText'])
                            <text text-anchor="middle"
                                  font-size="{{ $seg['fontSize'] }}"
                                  font-weight="600"
                                  fill="rgba(255,255,255,0.95)"
                                  transform="rotate({{ $seg['centerAngle'] - 90 }}, {{ $seg['textX'] }}, {{ $seg['textY'] }})"
                                  style="pointer-events:none; font-family:system-ui,sans-serif;">
                                @if (count($seg['titleLines']) === 2)
                                    <tspan x="{{ $seg['textX'] }}" y="{{ round($seg['textY'] - $seg['fontSize'] * 0.65, 2) }}">{{ $seg['titleLines'][0] }}</tspan>
                                    <tspan x="{{ $seg['textX'] }}" y="{{ round($seg['textY'] + $seg['fontSize'] * 0.65, 2) }}">{{ $seg['titleLines'][1] }}</tspan>
                                @else
                                    <tspan x="{{ $seg['textX'] }}" y="{{ $seg['textY'] }}">{{ $seg['titleLines'][0] }}</tspan>
                                @endif
                            </text>
                        @endif
                    @endforeach

                    <circle cx="200" cy="200" r="180"
                            fill="none"
                            stroke="rgba(255,255,255,0.08)"
                            stroke-width="2" />
                </g>

                <polygon points="193,3 207,3 200,24"
                         fill="rgb(23,221,98)"
                         filter="drop-shadow(0 2px 4px rgba(0,0,0,0.6))" />

                <circle cx="200" cy="200" r="65"
                        fill="rgb(23,221,98)"
                        stroke="rgba(0,0,0,0.15)"
                        stroke-width="2"
                        class="cursor-pointer"
                        wire:click="clickCenter" />

                <text x="200" y="193"
                      text-anchor="middle"
                      dominant-baseline="middle"
                      font-size="22"
                      font-weight="700"
                      fill="#18181b"
                      style="pointer-events:none; font-family:system-ui,sans-serif;">
                      {{ $readyCount }}/{{ $presentCount > 2 ? $presentCount : '2'}}
                </text>

                <text x="200" y="218"
                      text-anchor="middle"
                      dominant-baseline="middle"
                      font-size="11"
                      fill="rgba(0,0,0,0.6)"
                      style="pointer-events:none; font-family:system-ui,sans-serif;">
                    {{ $iAmReady ? 'pronto' : 'clique' }}
                </text>
            </svg>

            @if ($result)
                <div x-show="showResult"
                     x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400 mb-3">Filme sorteado</p>
                    <a href="{{ route('movies.show', $result['slug']) }}"
                       wire:navigate
                       class="flex items-center gap-4 group">
                        @if ($result['poster'])
                            <img src="{{ asset('storage/' . $result['poster']) }}"
                                 alt="{{ $result['title'] }}"
                                 class="w-16 rounded-lg object-cover flex-shrink-0"
                                 style="aspect-ratio:2/3;" />
                        @else
                            <div class="w-16 rounded-lg bg-zinc-800 flex-shrink-0" style="aspect-ratio:2/3;"></div>
                        @endif
                        <div>
                            <h2 class="text-lg font-bold group-hover:underline" style="color:rgb(23,221,98)">
                                {{ $result['title'] }}
                            </h2>
                            <p class="text-sm text-zinc-400 mt-0.5">Ver filme →</p>
                        </div>
                    </a>
                </div>
            @endif

            <div class="w-full mt-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400 mb-2">Filmes na watchlist</p>
                <div class="flex flex-col gap-1">
                    @foreach ($watchlistList as $item)
                        {{-- The drawn movie leaves the list exactly when the result card
                             appears — same Alpine state, so there is no separate delay. --}}
                        <div wire:key="wl-{{ $item['movie_id'] }}-{{ $item['drawn'] ? 'd' : 'n' }}"
                             class="flex items-center gap-2 text-sm"
                             @if ($item['drawn']) x-show="!showResult" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @endif>
                            <span style="width:0.75rem; height:0.75rem; border-radius:2px; flex-shrink:0; background:{{ $item['color'] }};"></span>
                            <span class="truncate text-zinc-700 dark:text-zinc-300">{{ $item['title'] }}</span>
                            <span class="ml-auto text-zinc-400 text-xs flex-shrink-0">{{ $item['user_name'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    @endif
</div>
