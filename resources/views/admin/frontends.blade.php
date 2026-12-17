@use('App\Support\FrontendReport', 'R')
@php
    $modes = \App\Support\Frontend::MODES;
    $t = $report['totals'];
    $back = $report['switchBack'];
    $eng = $report['engagement'];
    $eventLabels = ['review' => 'Reviews', 'status' => 'Mudanças de status'];
@endphp
<x-layouts.app title="Clássico x Gem-Prime's Cut">
    <section class="fa">
        <header class="fa-head">
            <div>
                <h1>Clássico x Gem-Prime's Cut</h1>
                <p class="fa-muted">Tempo ativo conta só com a aba visível e em uso (heartbeat a cada 30s). Uma "pessoa" é um usuário logado ou um navegador anônimo.</p>
            </div>
            <nav class="fa-ranges">
                @foreach (R::RANGES as $key => $label)
                    <a href="{{ route('admin.frontends', ['range' => $key]) }}" @class(['is-on' => $range === (string) $key])>{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <div class="fa-tiles">
            <div class="fa-tile"><span>Pessoas</span><strong>{{ $t['people'] }}</strong></div>
            <div class="fa-tile"><span>Horas ativas</span><strong>{{ number_format($t['hours'], 1, ',', '.') }}</strong></div>
            <div class="fa-tile"><span>Trocas (coroa)</span><strong>{{ $t['switches'] }}</strong></div>
            <div class="fa-tile"><span>Já testaram o GPC</span><strong>{{ R::percent($report['discovery']) }}</strong></div>
            <div class="fa-tile"><span>Voltam em até {{ R::BOUNCE }}s</span><strong>{{ R::percent($back['bounceRate']) }}</strong></div>
            <div class="fa-tile"><span>Ping-pong (3+ trocas)</span><strong>{{ $report['pingPong'] }}</strong></div>
        </div>

        <h2>Quem usa mais cada um</h2>
        <table class="fa-table">
            <thead><tr><th></th>@foreach ($modes as $f)<th class="fa-{{ $f }}">{{ R::label($f) }}</th>@endforeach</tr></thead>
            <tbody>
                <tr>
                    <th>Pessoas que passam mais tempo nele</th>
                    @foreach ($modes as $f)
                        <td>{{ $report['preferred'][$f]['count'] }} <small>({{ R::percent($report['preferred'][$f]['share']) }})</small></td>
                    @endforeach
                </tr>
                <tr>
                    <th>Onde estão agora (último uso)</th>
                    @foreach ($modes as $f)
                        <td>{{ $report['current'][$f]['count'] }} <small>({{ R::percent($report['current'][$f]['share']) }})</small></td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        <div class="fa-split" aria-hidden="true">
            @foreach ($modes as $f)
                <span class="fa-bg-{{ $f }}" style="flex: {{ max(0.0001, $report['preferred'][$f]['share'] ?? 0) }}"></span>
            @endforeach
        </div>

        <h2>Tempo</h2>
        <table class="fa-table">
            <thead><tr><th></th>@foreach ($modes as $f)<th class="fa-{{ $f }}">{{ R::label($f) }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ([
                    'perPerson' => 'Tempo total por pessoa',
                    'perDay'    => 'Tempo por pessoa por dia de uso',
                    'stintLen'  => 'Sessão contínua (até trocar ou sumir 30min)',
                ] as $key => $label)
                    <tr>
                        <th>{{ $label }}</th>
                        @foreach ($modes as $f)
                            <td>média {{ R::duration($report[$key][$f]['mean']) }} · mediana {{ R::duration($report[$key][$f]['median']) }} <small>(n={{ $report[$key][$f]['count'] }})</small></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Quanto tempo ficam antes de trocar de volta</h2>
        <table class="fa-table">
            <thead><tr><th></th>@foreach ($modes as $f)<th class="fa-{{ $f }}">No {{ R::label($f) }}, antes de trocar</th>@endforeach</tr></thead>
            <tbody>
                <tr>
                    <th>Tempo ativo até clicar na coroa</th>
                    @foreach ($modes as $f)
                        <td>média {{ R::duration($back[$f]['active']['mean']) }} · mediana {{ R::duration($back[$f]['active']['median']) }} <small>(n={{ $back[$f]['active']['count'] }})</small></td>
                    @endforeach
                </tr>
                <tr>
                    <th>Tempo de relógio entre ir e voltar</th>
                    @foreach ($modes as $f)
                        <td>média {{ R::duration($back[$f]['wall']['mean']) }} · mediana {{ R::duration($back[$f]['wall']['median']) }} <small>(n={{ $back[$f]['wall']['count'] }})</small></td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        <p class="fa-muted">
            {{ $back['returns'] }} idas e voltas, {{ $back['bounces'] }} delas em até {{ R::BOUNCE }}s.
            Ficaram no GPC após {{ R::STICKY_DAYS }} dias: {{ $report['sticky']['stayed'] }} de {{ $report['sticky']['eligible'] }}
            ({{ R::percent($report['sticky']['share']) }}) entre quem trocou há uma semana ou mais e voltou depois.
        </p>

        <h2>Engajamento por hora ativa</h2>
        <table class="fa-table">
            <thead><tr><th></th>@foreach ($modes as $f)<th class="fa-{{ $f }}">{{ R::label($f) }}</th>@endforeach</tr></thead>
            <tbody>
                <tr>
                    <th>Horas ativas</th>
                    @foreach ($modes as $f)<td>{{ number_format($eng[$f]['hours'], 1, ',', '.') }}</td>@endforeach
                </tr>
                <tr>
                    <th>Páginas vistas / hora</th>
                    @foreach ($modes as $f)<td>{{ $eng[$f]['pageViews'] === null ? '—' : number_format($eng[$f]['pageViews'], 1, ',', '.') }}</td>@endforeach
                </tr>
                @foreach ($eng['types'] as $type)
                    <tr>
                        <th>{{ $eventLabels[$type] ?? $type }} / hora</th>
                        @foreach ($modes as $f)<td>{{ $eng[$f]['events'][$type] === null ? '—' : number_format($eng[$f]['events'][$type], 2, ',', '.') }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Por grupo</h2>
        <table class="fa-table">
            <thead>
                <tr>
                    <th></th><th>Pessoas</th>
                    @foreach ($modes as $f)<th class="fa-{{ $f }}">Preferem {{ R::label($f) }}</th>@endforeach
                    @foreach ($modes as $f)<th class="fa-{{ $f }}">Tempo médio no {{ R::label($f) }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($report['segments'] as $label => $row)
                    <tr>
                        <th>{{ $label }}</th>
                        <td>{{ $row['people'] }}</td>
                        @foreach ($modes as $f)<td>{{ R::percent($row['preferred'][$f]['share']) }}</td>@endforeach
                        @foreach ($modes as $f)<td>{{ R::duration($row['mean'][$f]) }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2>Onde clicam na coroa</h2>
        @if ($report['pages']->isEmpty())
            <p class="fa-muted">Nenhuma troca ainda.</p>
        @else
            <table class="fa-table">
                <thead><tr><th>Página</th><th>Saindo do</th><th>Trocas</th></tr></thead>
                <tbody>
                    @foreach ($report['pages'] as $row)
                        <tr><td><code>{{ $row['page'] }}</code></td><td class="fa-{{ $row['from'] }}">{{ R::label($row['from']) }}</td><td>{{ $row['count'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2>Minutos ativos por dia</h2>
        <p class="fa-legend">@foreach ($modes as $f)<span><i class="fa-bg-{{ $f }}"></i>{{ R::label($f) }}</span>@endforeach</p>
        @if ($report['daily']['days']->isEmpty())
            <p class="fa-muted">Sem dados ainda.</p>
        @else
            <div class="fa-daily">
                @foreach ($report['daily']['days'] as $day => $mins)
                    <div class="fa-day">
                        <span class="fa-date">{{ \Illuminate\Support\Carbon::parse($day)->format('d/m') }}</span>
                        <div class="fa-bars">
                            @foreach ($modes as $f)
                                <div class="fa-bar fa-bg-{{ $f }}" style="width: {{ $mins[$f] / $report['daily']['max'] * 100 }}%"
                                    title="{{ R::label($f) }}: {{ number_format($mins[$f], 0, ',', '.') }} min"></div>
                            @endforeach
                        </div>
                        <span class="fa-muted">{{ number_format($mins['classic'], 0, ',', '.') }} / {{ number_format($mins['gpc'], 0, ',', '.') }} min</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <style>
        .fa { --fa-classic: #5865F2; --fa-gpc: #e0a526; --fa-line: color-mix(in srgb, currentColor 15%, transparent);
              max-width: 72rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        .fa h1 { font-size: 1.6rem; font-weight: 700; }
        .fa h2 { font-size: 1.15rem; font-weight: 600; margin: 2rem 0 .75rem; }
        .fa-muted, .fa small { opacity: .65; font-size: .85rem; }
        .fa-head { display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: flex-start; }
        .fa-ranges { display: flex; gap: .25rem; }
        .fa-ranges a { padding: .3rem .7rem; border: 1px solid var(--fa-line); border-radius: .5rem; font-size: .85rem; }
        .fa-ranges a.is-on { background: color-mix(in srgb, currentColor 12%, transparent); font-weight: 600; }
        .fa-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: .75rem; margin-top: 1.25rem; }
        .fa-tile { border: 1px solid var(--fa-line); border-radius: .75rem; padding: .8rem 1rem; display: flex; flex-direction: column; gap: .2rem; }
        .fa-tile span { font-size: .8rem; opacity: .7; }
        .fa-tile strong { font-size: 1.5rem; }
        .fa-table { width: 100%; border-collapse: collapse; font-size: .9rem; display: block; overflow-x: auto; }
        .fa-table th, .fa-table td { text-align: left; padding: .5rem .75rem; border-bottom: 1px solid var(--fa-line); vertical-align: top; }
        .fa-table tbody th { font-weight: 500; opacity: .85; }
        .fa-classic { color: var(--fa-classic); }
        .fa-gpc { color: var(--fa-gpc); }
        .fa-bg-classic { background: var(--fa-classic); }
        .fa-bg-gpc { background: var(--fa-gpc); }
        .fa-split { display: flex; height: .6rem; border-radius: 99px; overflow: hidden; margin-top: .75rem; gap: 2px; }
        .fa-legend { display: flex; gap: 1rem; font-size: .85rem; }
        .fa-legend i { display: inline-block; width: .7rem; height: .7rem; border-radius: 2px; margin-right: .35rem; }
        .fa-daily { display: flex; flex-direction: column; gap: .35rem; }
        .fa-day { display: grid; grid-template-columns: 3.5rem 1fr 7rem; gap: .75rem; align-items: center; font-size: .85rem; }
        .fa-bars { display: flex; flex-direction: column; gap: 2px; }
        .fa-bar { height: .45rem; border-radius: 2px; min-width: 1px; }
    </style>
</x-layouts.app>
