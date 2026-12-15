<x-layouts.app title="Sala de cinema">
    @php($preview = app()->environment('local') && config('studio.enabled'))
    <div class="cm-theatre">
        <header>
            <div>
                <h1>Sala de cinema</h1>
                @if ($preview)
                    <p>Prévia local · Pôr do sol no lago</p>
                @elseif ($src)
                    <p>Assista com o grupo na sala compartilhada do Neko.</p>
                @endif
            </div>
            @if ($src && !$preview)
                <div class="cm-theatre__actions">
                    @if (auth()->user()?->is_admin)
                        <form method="POST" action="{{ route('neko.reload') }}"
                            onsubmit="return confirm('Reiniciar a sessão? Todo mundo vai reconectar.')">
                            @csrf
                            <button type="submit" class="cm-flat-button">Reiniciar sessão</button>
                        </form>
                    @endif
                    <a href="{{ $src }}" target="_blank" rel="noopener noreferrer">Abrir em nova aba ↗</a>
                </div>
            @endif
        </header>
        @if (session('neko_status') && !$preview)
            <p role="status" @class(['cm-notice', 'cm-notice--error' => !session('neko_ok')])>{{ session('neko_status') }}</p>
        @endif
        @if ($preview)
            <figure class="cm-screen cm-screen--demo" aria-label="Pôr do sol no lago, animação de 12 segundos"
                x-data="{
                    progress: 0, playing: false, frame: null,
                    toggle() {
                        if (this.playing) return this.pause();
                        if (this.progress >= 100) this.progress = 0;
                        this.playing = true;
                        let last = performance.now();
                        const step = now => {
                            if (!this.playing) return;
                            this.progress = Math.min(100, this.progress + Math.max(0, now-last)/120);
                            last = now;
                            if (this.progress >= 100) return this.pause();
                            this.frame = requestAnimationFrame(step);
                        };
                        this.frame = requestAnimationFrame(step);
                    },
                    pause() { cancelAnimationFrame(this.frame); this.playing = false; },
                    destroy() { this.pause(); },
                    get time() { return '0:' + String(Math.floor(this.progress * .12)).padStart(2,'0'); },
                }">
                <x-auth-panorama :interactive="true" />
                <div class="cm-playbar">
                    <button type="button" x-on:click="toggle()" x-bind:aria-label="playing ? 'Pausar' : 'Reproduzir'">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path x-show="!playing" d="M6 3l15 9-15 9Z"/>
                            <path x-show="playing" x-cloak d="M5 4h5v16H5zm9 0h5v16h-5z"/>
                        </svg>
                    </button>
                    <input type="range" min="0" max="100" step="0.1" aria-label="Posição da prévia" x-model.number="progress" x-bind:aria-valuetext="time"/>
                    <span><span x-text="time">0:00</span> / 0:12</span>
                    <button type="button" aria-label="Alternar tela cheia" x-show="document.fullscreenEnabled"
                        x-on:click="document.fullscreenElement ? document.exitFullscreen() : $root.requestFullscreen()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9V3h6m6 0h6v6M3 15v6h6m6 0h6v-6"/></svg>
                    </button>
                </div>
            </figure>
            <p class="cm-theatre__note">Esta prévia funciona só neste dispositivo. A sala compartilhada está desconectada.</p>
        @elseif ($src)
            <div class="cm-screen cm-screen--live" x-data
                @neko-reload.window="
                    const f = $refs.frame;
                    f.src = 'about:blank';
                    requestAnimationFrame(() => f.src = f.dataset.src);
                ">
                <iframe title="Neko, sessão compartilhada" x-ref="frame" data-src="{{ $src }}" src="{{ $src }}"
                    allow="autoplay; clipboard-read; clipboard-write; fullscreen; microphone; camera; display-capture"
                    allowfullscreen>
                </iframe>
            </div>
        @else
            <div class="cm-screen cm-screen--empty">
                <x-auth-panorama />
                <div>
                    <h2>A sala está fechada</h2>
                    <p>{{ auth()->user()?->is_admin ? 'Configure NEKO_URL no servidor para abrir a sala.' : 'Enquanto isso, escolha o próximo filme com o grupo.' }}</p>
                    <a class="cm-flat-button" href="{{ route('wheel') }}" wire:navigate>Abrir roleta</a>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
