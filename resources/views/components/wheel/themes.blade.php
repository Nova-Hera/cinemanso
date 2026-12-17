<div class="cw-themes" @click.outside="picker=false" @keydown.escape.stop="picker=false; $refs.themeToggle.focus()" @focusout="if (!$el.contains($event.relatedTarget)) picker=false">
    <button class="cw-action" type="button" x-ref="themeToggle" :aria-expanded="picker" @click="picker=!picker" aria-label="Tema da roleta" title="Tema da roleta">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 3c-5 0-8 5-8 10a9 9 0 0 0 9 8c4 0 4-2 3-4s0-3 3-3c8 0 5-11-7-11Z"/><g fill="currentColor"><circle cx="7" cy="13" r=".7"/><circle cx="10" cy="8" r=".7"/><circle cx="16" cy="9" r=".7"/></g></svg>
        <span class="cw-action-label" x-text="sceneLabel"></span>
    </button>
    <div class="cw-theme-panel" role="group" aria-label="Escolher tema" x-show="picker" x-transition.opacity.duration.150ms x-cloak>
        <strong>Tema da roleta</strong>
        @foreach([
            ['auto','Automático','Acompanha o tema do site'],
            ['cinema','Cinema','Cortinas e luzes de estreia'],
            ['emperor','Imperador','Coroa, louros e corrente de ouro'],
            ['adaptation','Adaptação','Oito raios e o giro original'],
            ['christmas','Natal','Neve, sinos e pinheiros'],
            ['orbit','Órbita','Planetas e acordes celestes']
        ] as [$value,$name,$note])
            <button type="button" :aria-pressed="theme === '{{ $value }}'" @click="choose('{{ $value }}')">
                <i class="cw-demo-{{ $value }}" aria-hidden="true">
                    @if ($value === 'emperor')
                        <x-wheel.crown/>
                    @endif
                </i><span>{{ $name }}<small>{{ $note }}</small></span>
                <span class="cw-selected" x-show="theme === '{{ $value }}'"><x-cm-icon name="check"/></span>
            </button>
        @endforeach
    </div>
</div>
