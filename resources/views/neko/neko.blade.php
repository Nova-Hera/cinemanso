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
            @include('studio.screen')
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
