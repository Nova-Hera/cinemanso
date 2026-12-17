@php
    $studio = \App\Support\Studio::active();
    $christmas = \App\Support\ChristmasTheme::active();
    $clip = storage_path('app/studio/audio/spin.mp3');
    $spinUrl = $studio
        ? (is_file($clip) && !is_link($clip) ? route('studio.spin') : null)
        : (is_file(public_path('storage/spin.mp3')) ? asset('storage/spin.mp3') : null);

    // Apply the original eight colours locally. Both modes use the very same saved sectors.
    $classicPalette = ['#facc15', '#f97316', '#6366f1', '#ec4899', '#06b6d4', '#f59e0b', '#8b5cf6', '#ef4444'];
    $classicColours = [];
    foreach ($palette as $index => $colour) {
        $classicColours[$colour] = $classicPalette[$index % count($classicPalette)];
    }
@endphp
<div class="flex flex-col items-center gap-6 pb-8" data-classic-wheel
     x-data="{
        rotation: 0,
        spinning: false,
        pending: false,
        showResult: false,
        animatedDrawId: null,
        spinDuration: {{ $spinMs }},
        cancelAnimation: null,
        soundTimer: null,
        stopJingle: null,
        unlockMusic: null,
        muted: localStorage.getItem('wheelMusicMuted') === '1',
        init() {
            this.$wire.$watch('drawId', () => this.$nextTick(() => this.syncDraw()));
            this.$nextTick(() => {
                this.initMusic();
                this.syncDraw();
            });
        },
        destroy() {
            this.cancelSpin();
            this.clearUnlock();
            this.$refs.xmasMusic?.pause();
        },
        syncDraw() {
            const { drawId, targetAngle, elapsedMs, initShowResult, initRotation } = this.$wire;
            if (drawId != null && drawId === this.animatedDrawId) return;
            if (drawId != null && targetAngle != null && !initShowResult) {
                this.spinTo({ drawId, targetAngle, elapsedMs });
                return;
            }
            this.cancelSpin();
            this.animatedDrawId = drawId;
            this.rotation = initRotation;
            this.showResult = drawId != null;
        },
        async centerClick() {
            if (this.pending || this.spinning) return;
            this.pending = true;
            try {
                if (this.showResult && this.$wire.drawId != null) {
                    await this.$wire.prepareNext(this.$wire.drawId);
                } else {
                    await this.$wire.clickCenter();
                }
            } finally {
                this.pending = false;
            }
        },
        cancelSpin() {
            this.cancelAnimation?.();
            this.cancelAnimation = null;
            this.spinning = false;
            clearTimeout(this.soundTimer);
            this.stopEffect();
        },
        spinTo(detail) {
            // A vote, Echo and polling can all announce the same draw.
            if (detail?.targetAngle == null || detail.drawId == null ||
                detail.drawId !== this.$wire.drawId || detail.drawId === this.animatedDrawId) return;
            const disc = this.$refs.disc;
            if (!disc) return;
            let start = this.rotation;
            if (this.spinning) {
                const matrix = new DOMMatrixReadOnly(getComputedStyle(disc).transform);
                start = Math.atan2(matrix.b, matrix.a) * 180 / Math.PI;
            }
            this.cancelSpin();
            this.animatedDrawId = detail.drawId;
            this.showResult = false;
            this.spinning = true;
            const delta = ((-detail.targetAngle - start) % 360 + 360) % 360;
            const end = start + 5 * 360 + delta;
            const elapsed = Math.max(0, Math.min(this.spinDuration, Number(detail.elapsedMs) || 0));
            const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Keep the classic curve and pointer. Seek into the shared clock on late joins.
            const rotate = angle => 'rotate(' + angle + 'deg)';
            const spin = disc.animate(reduced ? [{ opacity: .8 }, { opacity: 1 }] : [
                { transform: rotate(start) }, { transform: rotate(end) }
            ], { id: 'wheel-spin', duration: this.spinDuration, easing: 'cubic-bezier(0.17,0.67,0.12,0.99)' });
            if (!reduced) this.rotation = end % 360;
            if (elapsed) spin.currentTime = elapsed;
            this.cancelAnimation = () => {
                spin.onfinish = null;
                spin.cancel();
            };
            spin.onfinish = () => {
                if (detail.drawId !== this.animatedDrawId || this.$wire.drawId !== detail.drawId) return;
                this.rotation = end % 360;
                this.spinning = false;
                this.showResult = true;
                this.cancelAnimation = null;
                clearTimeout(this.soundTimer);
            };

            // The original sound starts two seconds before the reveal.
            this.soundTimer = setTimeout(() => {
                if (this.muted || !this.$root.isConnected || !this.spinning ||
                    detail.drawId !== this.animatedDrawId) return;
                if (this.$root.dataset.season === 'christmas' && window.playXmasJingle) {
                    this.stopJingle = window.playXmasJingle();
                } else if (this.$refs.spinAudio) {
                    const audio = this.$refs.spinAudio;
                    audio.currentTime = 0;
                    audio.play().catch(() => {});
                }
            }, Math.max(0, this.spinDuration - elapsed - 2000));
        },
        stopEffect() {
            this.stopJingle?.();
            this.stopJingle = null;
            this.$refs.spinAudio?.pause();
        },
        clearUnlock() {
            if (!this.unlockMusic) return;
            document.removeEventListener('pointerdown', this.unlockMusic);
            document.removeEventListener('keydown', this.unlockMusic);
            this.unlockMusic = null;
        },
        initMusic() {
            this.clearUnlock();
            const music = this.$refs.xmasMusic;
            if (!music) return;
            music.volume = 0.15;
            if (this.muted) {
                music.pause();
                return;
            }
            music.play().catch(error => {
                if (error.name !== 'NotAllowedError' || !music.isConnected || this.muted) return;
                this.clearUnlock();
                this.unlockMusic = () => this.initMusic();
                document.addEventListener('pointerdown', this.unlockMusic, { once: true });
                document.addEventListener('keydown', this.unlockMusic, { once: true });
            });
        },
        toggleMute() {
            this.muted = !this.muted;
            if (this.muted) this.stopEffect();
            this.initMusic();
            localStorage.setItem('wheelMusicMuted', this.muted ? '1' : '0');
        }
     }"
     data-season="{{ $christmas ? 'christmas' : 'cinema' }}"
     data-elapsed="{{ $elapsedMs }}"
     data-resolved="{{ $initShowResult ? 1 : 0 }}"
     @wheel-spin.window="spinTo($event.detail)"
     wire:poll.3000ms.keep-alive="poll">

    @if ($christmas && !$studio && is_file(public_path('storage/caramelldansen-christmas.mp3')))
        <audio x-ref="xmasMusic" src="{{ asset('storage/caramelldansen-christmas.mp3') }}" loop preload="none" wire:ignore></audio>
    @endif
    @if (!$christmas && $spinUrl)
        <audio x-ref="spinAudio" src="{{ $spinUrl }}" preload="auto" wire:ignore></audio>
    @endif

    <div class="w-full flex items-center justify-between">
        <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold tracking-tight">Roleta de Filmes</h1>
            @if ($christmas || $spinUrl)
            <button type="button" wire:ignore x-on:click="toggleMute()"
                    x-bind:aria-pressed="muted.toString()"
                    x-bind:aria-label="muted ? 'Ativar som' : 'Silenciar som'"
                    x-bind:title="muted ? 'Ativar som' : 'Silenciar som'"
                    class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-200/60 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100">
                <svg x-show="!muted" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>
                <svg x-show="muted" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 9.75 19.5 12m0 0 2.25 2.25M19.5 12l2.25-2.25M19.5 12l-2.25 2.25m-10.5-6 4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                </svg>
            </button>
            @endif
        </div>
        <div class="flex flex-col items-end gap-1.5">
            <span class="text-sm" style="color:{{ $readyCount >= $presentCount && $presentCount >= 2 ? 'rgb(23,221,98)' : 'rgb(161,161,170)' }}">
                {{ $readyCount }}/{{ $presentCount }} prontos
            </span>
            @if (!empty($presentUsers))
                <div class="flex items-center gap-1.5">
                    @foreach ($presentUsers as $u)
                        <div title="{{ $u['name'] }}"
                             class="relative w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0 ring-2 @if($u['ready']) ring-green-500 @else ring-zinc-600 @endif"
                             style="background:rgb(39,39,42); color:#fff;">
                            {{ mb_strtoupper($u['initials']) }}
                            @if ($u['picture'] && $u['picture'] !== 'default-profile.png')
                                <img src="{{ \App\Support\Studio::asset($u['picture']) }}" alt="{{ $u['name'] }}"
                                     class="absolute inset-0 w-full h-full rounded-full object-cover"
                                     onerror="this.hidden = true" />
                            @elseif (!$studio && is_file(public_path('storage/default-profile.png')))
                                <img src="{{ asset('storage/default-profile.png') }}" alt="{{ $u['name'] }}"
                                     class="absolute inset-0 w-full h-full rounded-full object-cover" />
                            @endif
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

                <g id="wheel-group" x-ref="disc" wire:ignore.self style="transform-origin:200px 200px"
                   :style="{ transform: 'rotate(' + rotation + 'deg)' }">
                    @foreach ($segments as $seg)
                        <path d="{{ $seg['path'] }}"
                              fill="{{ $classicColours[$seg['color']] ?? $seg['color'] }}"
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
                        class="cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2"
                        tabindex="0" role="button"
                        :aria-label="spinning ? 'Girando' : showResult ? 'Próxima rodada' : 'Confirmar presença e girar'"
                        :aria-disabled="spinning || pending"
                        @click="centerClick()"
                        @keydown.enter.prevent="centerClick()"
                        @keydown.space.prevent="centerClick()" />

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
                      font-size="11" wire:ignore
                      x-text="spinning ? 'girando' : showResult ? 'próxima' : ($wire.iAmReady ? 'pronto' : 'clique')"
                      fill="rgba(0,0,0,0.6)"
                      style="pointer-events:none; font-family:system-ui,sans-serif;">
                    {{ $iAmReady ? 'pronto' : 'clique' }}
                </text>
            </svg>

            @if ($result)
                <div x-cloak x-show="showResult && animatedDrawId === {{ $drawId }}" wire:key="classic-result-{{ $drawId }}" role="status"
                     x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="w-full rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 shadow-xl">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400 mb-3">Filme sorteado</p>
                    <a href="{{ route('movies.show', $result['slug']) }}"
                       wire:navigate
                       class="flex items-center gap-4 group">
                        @if ($result['poster'] || $studio)
                            <x-film-art :movie="$result" alt="" class="w-16 rounded-lg object-cover flex-shrink-0" style="aspect-ratio:2/3;" />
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
                             @if ($item['drawn']) x-show="!showResult || animatedDrawId !== {{ $drawId }}" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @endif>
                            <span style="width:0.75rem; height:0.75rem; border-radius:2px; flex-shrink:0; background:{{ $classicColours[$item['color']] ?? $item['color'] }};"></span>
                            <span class="truncate text-zinc-700 dark:text-zinc-300">{{ $item['title'] }}</span>
                            <span class="ml-auto text-zinc-400 text-xs flex-shrink-0">{{ $item['user_name'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    @endif
</div>
