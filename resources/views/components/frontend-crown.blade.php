@props(['expanded' => false])
@php
    $classic = \App\Support\CinemaMode::classic();
    $studioPage = request()->routeIs('studio.index');
    $label = $classic ? 'Clássico' : 'GPC';
@endphp

<a role="button" href="{{ route('frontend.switch', $classic ? 'gpc' : 'classic') }}"
        @class(['frontend-crown', 'is-active' => !$classic, 'cut-toggle', 'cut-toggle--expanded' => $expanded])
        title="Trocar versão · {{ $label }}" aria-haspopup="dialog" aria-controls="cinema-cuts"
        aria-label="Trocar versão do Cinemanso. Atual: {{ $label }}"
        onkeydown="if (event.key === ' ') { event.preventDefault(); this.click() }"
        onclick="const chooser = document.getElementById('cinema-cuts'); if (chooser?.showModal) { event.preventDefault(); chooser.showModal() }">
    <img src="{{ asset('images/gpc-crown.png') }}" alt="" width="28" height="28">
    <span>{{ $expanded ? 'Versão · '.$label : $label }}</span>
</a>
<dialog id="cinema-cuts" class="cut-dialog" aria-labelledby="cut-title" aria-describedby="cut-caption"
        onclick="if (event.target === this) this.close()">
    <div class="cut-body">
        <button class="cut-close" type="button" autofocus onclick="this.closest('dialog').close()" aria-label="Fechar seletor de versão">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m5 5 10 10M5 15 15 5"/></svg>
        </button>
        <p class="cut-kicker">Cinemanso <i aria-hidden="true"></i> Versão</p>
        <h2 id="cut-title">Escolha sua sessão</h2>
        <p id="cut-caption">Sua conta, seus filmes e suas notas continuam aqui.</p>
        <form action="{{ route('interface.switch') }}" method="POST" class="cut-choices"
              @unless($studioPage) onsubmit="this.elements.return_to.value = location.pathname + location.search + location.hash" @endunless>
            @csrf
            <input type="hidden" name="return_to" value="{{ $studioPage ? route('home', [], false) : request()->getRequestUri() }}">
            @foreach(['gpc' => ['GPC', 'Gem Prime’s Cut', 'Destaques, temas e sons para cada roleta.'], 'classic' => ['Clássico', 'Cinemanso original', 'Menu lateral, grade completa e roleta original.']] as $mode => [$name, $edition, $hint])
                @php($current = $classic === ($mode === 'classic'))
                <button type="submit" name="mode" value="{{ $mode }}" class="cut-option cut-{{ $mode }}"
                        @disabled($current) aria-label="{{ $current ? 'Versão atual' : 'Usar' }} {{ $name }}">
                    <svg viewBox="0 0 224 116" class="cut-art" aria-hidden="true">
                        @if ($mode === 'gpc')
                            <defs>
                                <linearGradient id="cut-dusk" x2="1" y2=".65"><stop stop-color="#301f39"/><stop offset="1" stop-color="#a44731"/></linearGradient>
                                <linearGradient id="cut-sunset" x2="0" y2="1"><stop stop-color="#9f3727"/><stop offset="1" stop-color="#ffd887"/></linearGradient>
                            </defs>
                            <rect width="224" height="116" fill="url(#cut-dusk)"/>
                            <g fill="none" stroke="#ffcd94" opacity=".18">
                                @foreach([46,60,74,88,102] as $r)<circle cx="160" cy="58" r="{{ $r }}"/>@endforeach
                            </g>
                            <path d="M16 32h25" stroke="#ff9879" stroke-width="3"/>
                            <path d="M16 47h59M16 57h41" stroke="#ffeddb" stroke-width="6"/>
                            <path d="M16 69h54M16 74h40" stroke="#f5ccc0" stroke-width="2"/>
                            <rect x="16" y="84" width="30" height="10" rx="5" fill="#ff825e"/>
                            <g class="cut-posters">
                                <g transform="rotate(16 179 60)"><rect x="157" y="26" width="46" height="68" rx="4" fill="#763534"/><circle cx="188" cy="59" r="11" fill="#ef9563"/></g>
                                <g transform="rotate(-14 127 60)"><rect x="104" y="25" width="45" height="68" rx="4" fill="#34466c"/><path d="m108 86 12-39 10 39" fill="#f7c496"/></g>
                                <rect x="126" y="15" width="55" height="86" rx="5" fill="url(#cut-sunset)"/>
                                <circle cx="156" cy="47" r="17" fill="#ffefb8"/>
                                <path d="M126 49Q145 61 181 65V87H126" fill="#a84920"/><path d="M126 78Q162 52 181 59V96Q181 101 176 101H131Q126 101 126 96" fill="#421f28"/>
                                <path d="M139 86h29" stroke="#ffd68b" stroke-width="3"/>
                            </g>
                        @else
                            <rect width="224" height="116" fill="#18181b"/>
                            <path d="M0 19h224M59 19v97" stroke="#414144"/>
                            <circle cx="12" cy="10" r="4" fill="#35d574"/><circle cx="212" cy="10" r="4" fill="#777781"/>
                            <path d="M21 10h32M10 31h27M10 44h36M10 57h33M10 70h24" stroke="#b3b3bf" stroke-width="3"/>
                            <rect x="7" y="38" width="45" height="12" rx="3" fill="#0b7436"/><path d="M12 44h30" stroke="#bff8d0" stroke-width="2"/>
                            @foreach(['#516275','#70534b','#52405d','#827053','#534865','#82473f','#3b6658','#485379'] as $i => $tone)
                                <g transform="translate({{ 69+($i%4)*37 }} {{ 28+intdiv($i,4)*47 }})">
                                    <rect width="32" height="41" rx="3" fill="{{ $tone }}"/>
                                    <circle cx="{{ $i%2 ? 20 : 11 }}" cy="14" r="7" fill="#ffe1a7" opacity=".8"/>
                                    <path d="M0 31 10 19 16 23 24 14 32 25V41H0" fill="#14141b" opacity=".65"/>
                                    <path d="M6 34h20" stroke="white" stroke-width="2" opacity=".7"/>
                                </g>
                            @endforeach
                        @endif
                    </svg>
                    <span class="cut-option-body">
                        <span class="cut-name">{{ $name }} <span aria-hidden="true">{{ $current ? '✓' : '↗' }}</span></span>
                        <span class="cut-edition">{{ $edition }}</span>
                        <span class="cut-hint">{{ $hint }}</span>
                        <span class="cut-action">{{ $current ? 'Em uso' : 'Usar '.$name }}</span>
                    </span>
                </button>
            @endforeach
        </form>
        @if (!$classic)
            <x-palette-picker />
        @endif
        <p class="cut-note">A escolha fica neste navegador. Salve suas edições antes de trocar.</p>
    </div>
</dialog>
