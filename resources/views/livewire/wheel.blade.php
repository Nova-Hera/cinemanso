<div class="cw"
     x-data="{
        historyOpen: false,
        picker: false,
        theme: localStorage.getItem('cinemanso.wheel.theme') || 'auto',
        get scene() {
            if (['cinema','christmas','orbit','adaptation','emperor'].includes(this.theme)) return this.theme;
            return document.documentElement.dataset.cinemaPalette === 'emperor' ? 'emperor' : this.$root.dataset.season;
        },
        get sceneLabel() {
            return { cinema: 'Cinema', christmas: 'Natal', orbit: 'Órbita', adaptation: 'Adaptação', emperor: 'Imperador' }[this.scene];
        },
        choose(value) {
            const previous = this.scene;
            this.theme = value;
            this.picker = false;
            if (this.scene !== previous) {
                this.stopSound?.();
                this.releaseChain();
                this.initMusic();
                this.syncCue();
            }
            this.$refs.themeToggle.focus();
            localStorage.setItem('cinemanso.wheel.theme', value);
        },
        async centerClick() {
            if (this.spinning) return;
            if (this.showResult && this.$wire.drawId != null) {
                const previousId = this.$wire.drawId;
                await this.$wire.prepareNext(previousId);
                if (this.$wire.drawId == null) {
                    this.rotation = 0;
                    this.showResult = false;
                    this.historyOpen = false;
                }
                return;
            }
            await this.$wire.clickCenter();
        },
        labelAngle(mid, x, y) {
            // Keep radial captions upright at the final angle, even after several spins.
            const facing = ((mid + this.rotation) % 360 + 360) % 360;
            const flip = facing > 180.01 && facing < 359.99 ? 180 : 0;
            return 'rotate(' + (mid - 90 + flip) + ' ' + x + ' ' + y + ')';
        },
        rotation: 0,
        spinning: false,
        showResult: false,
        animatedDrawId: null,
        spinDuration: {{ $spinMs }},
        stopSound: null,
        spinTrack: null,
        unlockMusic: null,
        spinAudioTimer: null,
        cuePlayed: false,
        reducedSpin: false,
        releaseChain() {
            this.$refs.imperialChain?.getAnimations().forEach(a => a.cancel());
            this.$refs.imperialGlow?.getAnimations().forEach(a => a.cancel());
        },
        sealChain() {
            if (this.scene !== 'emperor' || this.reducedSpin || document.hidden || !this.$root.isConnected
                || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            // One small recoil, then settle at the very same link. The pointer never shifts.
            this.$refs.imperialChain?.animate([
                { transform:'rotate(0)' }, { transform:'rotate(-1.4deg)', offset:.14 },
                { transform:'rotate(.55deg)', offset:.36 }, { transform:'rotate(-.16deg)', offset:.65 },
                { transform:'rotate(0)' }
            ], { duration:510, easing:'ease-out' });
            this.$refs.imperialGlow?.animate([
                { opacity:0 }, { opacity:.9, offset:.08 }, { opacity:.26, offset:.45 }, { opacity:0 }
            ], { duration:820, easing:'ease-out' });
            if (this.muted || this.cuePlayed || !window.cinemaEffects) return;
            this.cuePlayed = true;
            this.stopSound = window.cinemaEffects.flourish('emperor', '');
        },
        syncCue(spin) {
            clearTimeout(this.spinAudioTimer);
            // The imperial cue and its recoil share the disc's actual finish event.
            if (this.scene === 'emperor' || this.muted || this.reducedSpin || !this.spinning || this.cuePlayed || !window.cinemaEffects) return;
            spin ??= this.$refs.disc?.getAnimations().find(a => a.id === 'wheel-spin');
            if (!spin) return;
            const cue = window.cinemaEffects.cueTime(this.scene, spin.effect.getTiming().duration);
            const play = () => {
                if (this.muted || this.cuePlayed || !this.$root.isConnected || spin.playState === 'idle') return;
                const drift = (spin.currentTime || 0) - cue;
                if (drift < -12 && spin.playState !== 'finished') {
                    this.spinAudioTimer = setTimeout(play, -drift);
                    return;
                }
                this.cuePlayed = true;
                this.stopSound = window.cinemaEffects.flourish(this.scene, this.$root.dataset.sound, Math.max(0, drift));
            };
            this.spinAudioTimer = setTimeout(play, Math.max(0, cue - (spin.currentTime || 0)));
        },
        init() {
            // Livewire updates these attributes on every draw. Read them only
            // on mount so a poll cannot reset a running spin or its result.
            const initial = this.$el.dataset;
            this.rotation = Number(initial.rotation);
            this.$wire.$watch('drawId', id => {
                if (id) return;
                this.spinTrack?.stop();
                clearTimeout(this.spinAudioTimer);
                this.$refs.disc?.getAnimations().find(a => a.id === 'wheel-spin')?.cancel();
                this.spinning = false;
                this.releaseChain();
                this.stopSound?.();
                this.showResult = false;
                this.rotation = 0;
                this.animatedDrawId = null;
            });
            this.showResult = initial.resolved === '1';
            this.animatedDrawId = this.showResult ? Number(initial.draw) : null;
            this.$nextTick(() => {
                this.initMusic();
                if (initial.draw && !this.showResult && initial.target) {
                    this.spinTo({ drawId: Number(initial.draw), targetAngle: Number(initial.target), elapsedMs: Number(initial.elapsed) });
                }
            });
        },
        destroy() {
            this.releaseChain();
            this.$refs.disc?.getAnimations().find(a => a.id === 'wheel-spin')?.cancel();
            this.spinTrack?.stop();
            clearTimeout(this.spinAudioTimer);
            this.stopSound?.();
            this.clearUnlock();
            this.$refs.xmasMusic?.pause();
        },
        spinTo(detail) {
            if (!detail || detail.targetAngle == null) return;
            // Dedup: the same draw can reach us from up to three sources
            // (local dispatch, websocket echo, poll fallback) — animate only once.
            if (detail.drawId != null && detail.drawId === this.animatedDrawId) return;
            const wheel = this.$refs.disc;
            if (!wheel) return;
            this.releaseChain();
            this.animatedDrawId = detail.drawId ?? this.animatedDrawId;
            this.showResult = false;
            this.spinning = true;
            this.historyOpen = false;
            const previous = wheel.getAnimations().find(a => a.id === 'wheel-spin');
            let start = this.rotation;
            if (previous) {
                // A newer draw from another client takes over at the visible angle.
                const matrix = new DOMMatrixReadOnly(getComputedStyle(wheel).transform);
                start = Math.atan2(matrix.b, matrix.a) * 180 / Math.PI;
                previous.cancel();
            }
            const delta = ((-detail.targetAngle - start) % 360 + 360) % 360;
            const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const distance = (reduced ? 0 : 12 * 360) + delta;
            // Keep the pointer off the winner until the shared reveal, even without motion.
            this.reducedSpin = reduced;
            this.rotation = reduced ? start : start + distance;

            // Accelerate for 10%, then coast to a stop over 90%. Both curves
            // meet at 2.5 times the mean speed, with zero speed at either end.
            const rotate = degrees => 'rotate(' + degrees + 'deg)';
            const spin = wheel.animate(reduced ? [
                { opacity: 0.6 }, { opacity: 1 }
            ] : [
                { transform: rotate(start), easing: 'cubic-bezier(.333333,0,.666667,.333333)' },
                { transform: rotate(start + distance / 8), offset: 0.1, easing: 'cubic-bezier(.333333,.857143,.666667,1)' },
                { transform: rotate(this.rotation) },
            ], { id: 'wheel-spin', duration: this.spinDuration });
            const elapsed = Math.min(this.spinDuration - 1, Math.max(0, Number(detail.elapsedMs) || 0));
            if (elapsed) spin.currentTime = elapsed;
            if (!reduced) window.cinemaEffects?.adaptationMotion(spin, this.$refs.adaptRing, this.$refs.adaptLight);
            this.spinTrack?.stop();
            this.cuePlayed = false;
            this.spinTrack = reduced ? null : window.cinemaEffects?.follow(
                spin, this.$refs.needle, start, distance, this.$wire.segments,
                () => this.muted || this.cuePlayed ? null : this.scene,
                () => this.scene
            );
            spin.onfinish = () => {
                if (detail.drawId != null && this.animatedDrawId !== detail.drawId) return;
                if (reduced) this.rotation = (start + distance) % 360;
                this.spinning = false;
                this.showResult = true;
                this.sealChain();
            };
            this.stopSound?.();
            this.syncCue(spin);
        },
        muted: localStorage.getItem('wheelMusicMuted') === '1',
        clearUnlock() {
            if (!this.unlockMusic) return;
            document.removeEventListener('pointerdown', this.unlockMusic);
            document.removeEventListener('keydown', this.unlockMusic);
            this.unlockMusic = null;
        },
        initMusic() {
            this.clearUnlock();
            this.spinTrack?.sync();
            if (!this.muted && !this.spinning) window.cinemaEffects?.warmUp(this.scene);
            if (!this.muted && this.scene === 'adaptation') window.cinemaEffects?.preload(this.$root.dataset.sound);
            const music = this.$refs.xmasMusic;
            if (!music) return;
            music.volume = 0.15;
            music.muted = this.muted;
            if (this.muted || this.scene !== 'christmas') {
                music.pause();
                return;
            }
            music.play().catch(error => {
                if (error.name !== 'NotAllowedError' || !music.isConnected || this.muted || this.scene !== 'christmas') return;
                this.clearUnlock();
                this.unlockMusic = () => this.initMusic();
                document.addEventListener('pointerdown', this.unlockMusic, { once: true });
                document.addEventListener('keydown', this.unlockMusic, { once: true });
            });
        },
        toggleMute() {
            this.muted = !this.muted;
            if (this.muted) this.stopSound?.();
            this.initMusic();
            this.syncCue();
            localStorage.setItem('wheelMusicMuted', this.muted ? '1' : '0');
        }
     }"
     :class="{ 'is-spinning': spinning, 'is-resolved': showResult }"
     :data-scene="scene"
     data-season="{{ \App\Support\ChristmasTheme::active() ? 'christmas' : 'cinema' }}"
     data-elapsed="{{ $elapsedMs }}"
     data-target="{{ $targetAngle }}"
     data-sound="{{ \App\Support\Studio::active() && is_file(storage_path('app/studio/audio/spin.mp3'))
         ? route('studio.spin')
         : (is_file(public_path('storage/spin.mp3')) ? asset('storage/spin.mp3') : '') }}"
     data-rotation="{{ $initRotation }}"
     data-resolved="{{ $initShowResult ? 1 : 0 }}"
     data-draw="{{ $drawId }}"
     @wheel-spin.window="spinTo($event.detail)"
     wire:poll.3000ms.keep-alive="poll">

    @if (is_file(public_path('storage/caramelldansen-christmas.mp3')))
        <audio x-ref="xmasMusic" src="{{ asset('storage/caramelldansen-christmas.mp3') }}" loop preload="none" wire:ignore></audio>
    @endif
    @php
        // Draws saved with a previous palette still get matching swatches in the queue.
        $swatches = array_flip($palette);
        foreach ($segments as $index => $sector) {
            $swatches[$sector['color']] ??= $index % count($palette);
        }
        $remaining = count($watchlistList) - (int) collect($watchlistList)->contains('drawn', true);
        $canSpin = $presentCount >= 2 && $readyCount + (int)!$iAmReady >= $presentCount;
    @endphp
    <div class="cw-title">
        <div>
            <h1>Roleta de filmes</h1>
            <p>Uma escolha em grupo para a sessão de hoje.</p>
        </div>
        <div class="cw-actions" wire:ignore>
            <x-wheel.themes/>
            <button type="button" class="cw-action" @click="toggleMute()" :aria-label="muted ? 'Ativar som' : 'Silenciar som'" :title="muted ? 'Ativar som' : 'Silenciar som'">
                <span x-show="muted" x-cloak><x-cm-icon name="mute"/></span>
                <span x-show="!muted"><x-cm-icon name="sound"/></span>
            </button>
            <button type="button" class="cw-action" aria-label="Como funciona" @click="$refs.help.showModal()"><x-cm-icon name="help"/><span class="cw-action-label">Como funciona</span></button>
        </div>
    </div>

    <dialog wire:ignore class="cw-help" x-ref="help" aria-labelledby="wheel-help-title" @click.self="$refs.help.close()">
        <article>
            <form method="dialog"><button class="cw-action" aria-label="Fechar"><x-cm-icon name="close"/></button></form>
            <h2 id="wheel-help-title">Como funciona</h2>
            <h3>Escolha seus filmes</h3>
            <p>Adicione filmes à lista “Para assistir”. Só entram no sorteio as indicações de quem está na roleta.</p>
            <h3>Reúna o grupo</h3>
            <p>São necessárias pelo menos duas pessoas. Clique no centro para confirmar. Quando a última pessoa confirmar, a roleta gira.</p>
            <h3>Confira o resultado</h3>
            <p>O filme escolhido passa para “Assistindo”. Toque em “Próxima” para montar o disco com os filmes restantes. Quem ficou sem ganhar recebe mais chances nos próximos giros.</p>
            <p x-show="scene === 'emperor'" x-cloak><a style="text-decoration:underline;text-underline-offset:3px" href="{{ asset('audio/imperador.txt') }}" target="_blank" rel="noopener">Créditos do som de Imperador ↗</a></p>
        </article>
    </dialog>

    <div class="cw-grid">
        <section class="cw-stage" aria-label="Sorteio">
            <x-wheel.scenes/>
            <x-wheel.moonlight/>
            <div wire:ignore class="cw-sky" aria-hidden="true">
                @for ($i = 0; $i < 34; $i++)
                    <i style="left:{{ ($i*73+13)%97 }}%;top:{{ ($i*31+9)%96 }}%;--size:{{ ($i%4)*3+4 }}px;animation-delay:-{{ $i%7 }}s"></i>
                @endfor
            </div>

            @if (!empty($segments))
                <div class="cw-machine">
                    <svg viewBox="0 0 400 400" id="wheel-svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="cw-metal" x1=".2" x2=".75" y1="0" y2="1">
                                <stop stop-color="#ffdfa0"/><stop offset=".22" stop-color="#a65328"/><stop offset=".46" stop-color="#ffdd96"/>
                                <stop offset=".73" stop-color="#8d4326"/><stop offset=".93" stop-color="#edac5a"/><stop offset="1" stop-color="#ffdeaa"/>
                            </linearGradient>
                            <radialGradient id="cw-depth">
                                <stop offset=".32" stop-color="#150b1d" stop-opacity=".58"/><stop offset=".52" stop-color="#250820" stop-opacity=".04"/>
                                <stop offset=".9" stop-color="#ffc8a7" stop-opacity=".08"/><stop offset="1" stop-color="#120114" stop-opacity=".35"/>
                            </radialGradient>
                        </defs>
                        <circle cx="200" cy="200" r="198" fill="url(#cw-metal)"/>
                        <circle cx="200" cy="200" r="195" fill="#421f28" stroke="#230e17" stroke-width="2"/>
                        <circle cx="200" cy="200" r="193" fill="none" stroke="#99502e"/>
                        <circle cx="200" cy="200" r="181" fill="#271621" stroke="url(#cw-metal)" stroke-width="3"/>
                        <g id="wheel-group" x-ref="disc" wire:ignore.self style="transform-origin:200px 200px" :style="{ transform: 'rotate(' + rotation + 'deg)' }">
                            @foreach ($segments as $seg)
                                <path class="cw-slice cw-tone-{{ $swatches[$seg['color']] }}" d="{{ $seg['path'] }}" fill="{{ $seg['color'] }}" stroke="#ffddae" stroke-opacity=".52" stroke-width=".9"/>
                            @endforeach
                            <circle cx="200" cy="200" r="180" fill="url(#cw-depth)"/>
                            {{-- Half a pin from the needle at rest, matching spinScore. --}}
                            <g class="ci-pins" fill="url(#ci-brass)" stroke="#342815" stroke-width=".85">
                                @for ($pin = 0; $pin < 24; $pin++)
                                    <circle cx="200" cy="30" r="2.35" transform="rotate({{ ($pin + .5) * 15 }} 200 200)"/>
                                @endfor
                            </g>
                            @foreach ($segments as $seg)
                                @if ($seg['showText'])
                                    <text text-anchor="middle" font-size="{{ $seg['fontSize']+1 }}" font-weight="700" fill="#fff9ee"
                                        wire:key="label-{{ $seg['movie_id'] }}-{{ $seg['centerAngle'] }}" x-bind:transform="labelAngle({{ $seg['centerAngle'] }}, {{ $seg['textX'] }}, {{ $seg['textY'] }})">
                                        @foreach ($seg['titleLines'] as $line)
                                            <tspan x="{{ $seg['textX'] }}" y="{{ $seg['textY'] + 4 + ($loop->index - ($loop->count - 1) / 2) * 13 }}">{{ $line }}</tspan>
                                        @endforeach
                                    </text>
                                @endif
                            @endforeach
                        </g>
                        <circle cx="200" cy="200" r="179" fill="none" stroke="#ffdda0" stroke-opacity=".7"/>
                        <g class="cw-bulbs">
                            @for($b=0; $b<48; $b++)
                                <circle cx="200" cy="12" r="2.45" transform="rotate({{ $b*7.5 }} 200 200)"/>
                            @endfor
                        </g>
                    </svg>
                    <x-wheel.adaptation/>
                    <x-wheel.emperor/>
                    <svg class="cw-needle" x-ref="needle" viewBox="0 0 48 64" aria-hidden="true">
                        <path d="M24 60C18 46 4 29 4 20a20 18 0 1 1 40 0C44 30 30 46 24 60Z" fill="url(#cw-metal)" stroke="#ffddab" stroke-width="2"/>
                        <path d="M24 54V11H9Q7 20 12 30Z" fill="#ffe1a1"/>
                        <circle cx="24" cy="20" r="11" fill="#572233" stroke="#ffdf9c" stroke-width="2"/>
                        <circle cx="24" cy="20" r="6" fill="#ff9461"/>
                        <g class="ci-jewel">
                            <path d="M24 2 42 20 24 60 6 20Z" fill="url(#ci-gilt)" stroke="#f9de97" stroke-width="1.7"/>
                            <path d="M24 29 38 21 24 55Z" fill="#826131"/>
                            <path d="M24 29 10 21 24 55Z" fill="#fff0bc"/>
                            <path d="M24 5 39 20 24 38 9 20Z" fill="#062c1f" stroke="#fff0bd" stroke-width="1.3"/>
                            <path d="M24 8 24 20 12 20Z" fill="#8ef3c2"/>
                            <path d="M24 8 36 20H24Z" fill="#329866"/>
                            <path d="M12 20H24V34Z" fill="#1d815a"/>
                            <path d="M36 20H24V34Z" fill="#10543f"/>
                            <path d="M24 13 30 20 24 28 18 20Z" fill="#28bd7f"/>
                            <path d="M19 19 24 13 27 16Z" fill="#d0ffe3"/>
                        </g>
                    </svg>
                    <button type="button" class="cw-hub" x-on:click="centerClick()" :disabled="spinning || {{ $remaining === 0 ? 'true' : 'false' }}" wire:loading.attr="disabled" wire:target="clickCenter,prepareNext">
                        <x-cm-icon name="shuffle"/>
                        <x-wheel.crown/>
                        <svg class="ca-seal" viewBox="0 0 48 48" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="24" cy="24" r="16"/><circle cx="24" cy="24" r="4"/>
                            @for($i = 0; $i < 8; $i++)
                                <g transform="rotate({{ 45*$i }} 24 24)">
                                    <path d="M24 20V7"/><circle cx="24" cy="5" r="2.5" fill="currentColor"/>
                                </g>
                            @endfor
                        </svg>
                        <span x-show="!spinning && (!showResult || !$wire.drawId)">{{ $remaining === 0 ? 'Fim' : ($canSpin ? 'Girar' : ($iAmReady ? 'Pronto' : 'Confirmar')) }}</span>
                        <span x-show="!spinning && showResult && $wire.drawId" x-cloak>{{ $remaining === 0 ? 'Fim' : 'Próxima' }}</span>
                        <span x-show="spinning" x-cloak>Girando</span>
                    </button>
                </div>
            @else
                <div class="cw-no-films">
                    <x-cm-icon name="wheel"/>
                    <h2>O primeiro filme é seu</h2>
                    <p>Adicione uma indicação para começar a sessão.</p>
                    <button class="cm-add" onclick="Livewire.dispatch('open-new-movie')">Adicionar filme</button>
                </div>
            @endif
            <div class="cw-foot" aria-live="polite">
                @if ($result)
                    <a class="cw-winner" x-show="showResult" x-cloak x-transition.opacity.duration.300ms wire:navigate href="{{ route('movies.show', $result['slug']) }}">
                        <x-film-art :movie="$result" alt=""/><span><small>Filme sorteado</small><strong>{{ $result['title'] }}</strong></span>
                        <x-cm-icon name="next"/>
                    </a>
                @endif
                <div class="cw-presence">
                    <div class="cw-people">
                        @foreach($presentUsers as $u)
                            <span class="cw-person" title="{{ $u['name'] }}{{ $u['ready'] ? ' · pronto' : '' }}">
                                <x-cm-avatar :user="$u"/>
                                @if($u['ready'])<x-cm-icon name="check"/>@endif
                            </span>
                        @endforeach
                    </div>
                    <span x-show="!spinning">{{ $presentCount < 2 ? 'Aguardando companhia' : "$readyCount de $presentCount prontos" }}</span>
                    <span x-show="spinning" x-cloak>Sorteando…</span>
                </div>
            </div>
        </section>

        <section class="cw-rail">
            <div class="cw-tabs">
                <button @click="historyOpen=false" :aria-pressed="!historyOpen">
                    Na roleta <span x-text="{{ $remaining }} + (showResult ? 0 : {{ count($watchlistList) - $remaining }})">{{ count($watchlistList) }}</span>
                </button>
                <button @click="historyOpen=true" :aria-pressed="historyOpen"><x-cm-icon name="history"/> Histórico</button>
            </div>
            <div class="cw-queue" x-show="!historyOpen">
                @foreach($watchlistList as $item)
                    <a class="cw-row" wire:key="film-{{ $item['movie_id'] }}-{{ (int)$item['drawn'] }}" href="{{ route('movies.show',$item['slug']) }}" wire:navigate
                       @if($item['drawn']) x-show="!showResult" @endif>
                        <i class="cw-tone-{{ $swatches[$item['color']] ?? ($loop->index % count($palette)) }}" style="--film-color:{{ $item['color'] }}"></i>
                        <x-film-art :movie="$item" class="cw-poster" alt=""/>
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['user_name'] }}</small></span>
                        <x-cm-icon name="next"/>
                    </a>
                @endforeach
                @if (!$remaining)
                    <p class="cw-note" @if($result) x-show="showResult" @endif>Fila vazia. Inclua um filme em “Para assistir” para o próximo giro.</p>
                @endif
            </div>
            <div class="cw-queue" x-cloak x-show="historyOpen">
                @foreach($history as $draw)
                    <a class="cw-row" href="{{ route('movies.show',$draw->movie->slug) }}" wire:navigate wire:key="history-{{ $draw->id }}-{{ (int)($draw->id === $drawId) }}"
                        @if($draw->id === $drawId) x-show="showResult" @endif>
                        <x-film-art :movie="$draw->movie" class="cw-poster" alt=""/>
                        <span><strong>{{ $draw->movie->title }}</strong><small>{{ $draw->drawn_at->timezone('America/Sao_Paulo')->format('d/m/Y · H:i') }}</small></span>
                        <x-cm-icon name="next"/>
                    </a>
                @endforeach
                @if ($history->isEmpty() || ($history->count() === 1 && $drawId))
                    <p class="cw-note" x-show="!showResult || !$wire.drawId">Os últimos sorteios vão aparecer aqui.</p>
                @endif
            </div>
            <button type="button" class="cw-add" onclick="Livewire.dispatch('open-new-movie')"><x-cm-icon name="plus"/> Adicionar filme</button>
        </section>
    </div>
</div>
