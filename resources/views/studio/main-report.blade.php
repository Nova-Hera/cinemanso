@php
    $base = config('cinemanso.classic_base');
    $pending = $report && $report['main'] !== $base;
    $status = match (true) {
        !$report => 'Consulta pendente',
        $report['status'] === 'behind' => 'Base ausente da branch local',
        ($report['offline'] ?? false) => 'Comparação offline',
        $report['status'] === 'diverged' => 'Históricos divergentes',
        $pending => 'Atualização para revisar',
        default => 'Em dia na última consulta',
    };
@endphp
<details class="st-main" @if($pending) open @endif>
    <summary>
        <span><span class="st-main-dot" aria-hidden="true"></span> Clássico <code>{{ substr($base, 0, 7) }}</code></span>
        <span>{{ $status }}@if($report) · <time datetime="{{ $report['checkedAt'] }}">{{ \Illuminate\Support\Carbon::parse($report['checkedAt'])->timezone('America/Sao_Paulo')->format('d/m · H:i') }}</time>@endif</span>
    </summary>
    <div class="st-main-info">
        @if($report)
            @if($report['status'] === 'behind')
                <p>O histórico desta branch ainda não contém a referência aprovada. Confira a branch local antes de integrar.</p>
            @endif
            <p>{{ ($report['offline'] ?? false) ? 'Referência local' : 'GitHub · main' }} <code>{{ substr($report['main'], 0, 7) }}</code>
                · {{ \Illuminate\Support\Carbon::parse($report['checkedAt'])->timezone('America/Sao_Paulo')->format('d/m/Y · H:i') }} (Brasília)</p>
            @if($pending)
                <p>{{ count($report['files']) }} arquivo(s) com mudanças · {{ count($report['collisions'] ?? []) }} em comum com a GPC · {{ count($report['classic'] ?? []) }} para conferir no Clássico</p>
                @foreach(collect($report['files'])->groupBy('area') as $area => $changes)
                    <details>
                        <summary>{{ $area }} ({{ $changes->count() }})</summary>
                        <ul>
                            @foreach($changes as $change)
                                <li><code>{{ $change['path'] }}</code> {{ $change['overlap'] ? '· também mudou na GPC' : '' }} {{ $change['classic'] ? '· conferir Clássico' : '' }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endforeach
                <a href="https://github.com/Nova-Hera/cinemanso/compare/{{ $base }}...{{ $report['main'] }}" target="_blank" rel="noopener noreferrer">Comparar no GitHub ↗</a>
            @endif
        @endif
        <p>Ao abrir o Estúdio pelo atalho, uma consulta em segundo plano verifica a main. Recarregue para ver o horário da última consulta bem-sucedida. Para repetir, use <code>npm run check:main</code> e recarregue esta página. As mudanças aguardam revisão.</p>
    </div>
</details>
