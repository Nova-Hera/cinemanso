<x-layouts.app title="Estúdio de testes">
    @vite('resources/css/studio.css')
    @if(\App\Support\CinemaMode::classic())
        <script>
            // The studio uses GPC. Start classic pages with a fresh stylesheet, even via search.
            document.addEventListener('livewire:navigate', event => {
                event.preventDefault();
                location.assign(event.detail.url.href);
            });
        </script>
    @endif
    @php
        $demo = auth()->id() === 1;
        $profile = auth()->user()?->username ?: 'testelocal';
        $sets = [
            ['wheel', 'Roleta', 'Movimento e presença', 4,
                'Confira se a seta para no filme sorteado. Clique durante o giro e verifique se o resultado continua o mesmo.',
                ['Abrir roleta' => route('wheel'), 'Fila de filmes' => route('movies.index', ['status' => 'watchlist'])]],
            ['home', 'Início e busca', 'Descoberta', 2,
                'Visite uma ficha e volte ao início. Use a lupa para procurar um filme e depois uma pessoa.',
                ['Início' => route('home'), 'Buscar' => 'open-search']],
            ['film', 'Catálogo e ficha', 'Curadoria', 3,
                'Filtre por gênero, altere a ordenação e confira quais itens continuam na lista. Abra uma ficha para mudar o estado.',
                ['Catálogo' => route('movies.index'), 'Ficção científica' => route('movies.index', ['genre' => 'Ficção Científica']), 'Ficha' => route('movies.show', 'duna')]],
            ['list', 'Avaliações', 'Crítica e dados', 3,
                'Escreva sua primeira crítica de La La Land. Em Blade Runner, edite a sua nota e compare a média com as outras estatísticas.',
                ['Escrever' => route('movies.show', 'la-la-land').'#avaliacoes', 'Editar e comparar' => route('movies.show', 'blade-runner').'#avaliacoes']],
            ['users', 'Perfil e preferências', 'Comunidade', 2,
                'Compare os filmes de dois perfis e confira a aparência nos temas claro e escuro.',
                ['Meu perfil' => route('users.show', $profile), 'Luna' => route('users.show', 'luna'), 'Aparência' => route('settings.appearance')]],
            ['tv', 'Sala compartilhada', 'Exibição', 3,
                'Confira o estado sem transmissão. O estúdio mantém o serviço Neko desconectado.',
                ['Abrir sala' => route('neko')]],
            ['dev', 'Acesso e conta', 'Operações', 3,
                'Teste o cadastro e a recuperação com dados fictícios. O envio de e-mail está desligado.',
                auth()->check() ? ['Configurações' => route('settings.profile'), 'Senha' => route('settings.password'), 'Sair para testar acesso' => 'logout']
                    : ['Entrar' => route('login'), 'Criar conta' => route('register'), 'Recuperar senha' => route('password.request')]],
        ];
    @endphp

    <div class="st-room">
        <header class="st-title">
            <div>
                <p class="st-label"><x-cm-icon name="dev"/> Ambiente local</p>
                <h1>Estúdio de testes</h1>
            </div>
            @if($demo)
                <p class="st-session"><x-cm-icon name="check"/> Sessão de teste · {{ auth()->user()->name }}</p>
            @else
                <form method="POST" action="{{ route('studio.login') }}">
                    @csrf
                    <button class="st-action st-access">Entrar como TesteLocal <x-cm-icon name="next"/></button>
                </form>
            @endif
        </header>

        @if(session('studioMessage'))
            <p role="status" class="st-note">{{ session('studioMessage') }}</p>
        @endif

        @include('studio.main-report')

        <section aria-labelledby="st-wheel-title" class="st-focus">
            <div class="st-disc" aria-hidden="true">
                <svg viewBox="0 0 300 300" fill="none">
                    <circle cx="150" cy="150" r="146" stroke="#ffca75" stroke-width="1"/>
                    <circle cx="150" cy="150" r="137" stroke="#ffca75" stroke-width="6" stroke-dasharray="2 7"/>
                    @foreach(['#e76540', '#932d39', '#fac472', '#69273d', '#bf413a', '#ef9961', '#a42d40', '#75384e', '#ef7548'] as $color)
                        <path d="M150 150 106.91 31.6 A126 126 0 0 1 193.09 31.6Z" fill="{{ $color }}" transform="rotate({{ $loop->index * 40 }} 150 150)" stroke="#301e2d" stroke-width="2"/>
                    @endforeach
                    <circle cx="150" cy="150" r="44" fill="#241322" stroke="#ffca75" stroke-width="4"/>
                    <path d="M140 131v38l30-19Z" fill="#ffca75"/>
                </svg>
            </div>
            <div class="st-focus-body">
                <h2 id="st-wheel-title">Ensaiar o sorteio</h2>
                <p>Entre na roleta com Luna e Leo prontos para jogar ou veja como a sala funciona sem convidados e sem filmes.</p>
                <div class="st-actions">
                    @foreach(['ready' => 'Preparar nove filmes', 'empty' => 'Ver sala vazia', 'reset' => 'Reiniciar roleta'] as $scenario => $label)
                        <form action="{{ route('studio.'.$scenario) }}" method="POST">
                            @csrf
                            <button class="st-action @if($loop->first) st-primary @endif">
                                <x-cm-icon :name="['ready' => 'wheel', 'empty' => 'users', 'reset' => 'history'][$scenario]"/>
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
                <small>Os cenários usam TesteLocal e limpam votos e sorteios desta simulação. Os filmes extras ficam no catálogo. Novas inclusões participam da rodada.</small>
            </div>
        </section>

        <div class="st-map" x-data="{ query: '' }">
            <header>
                <h2>Setores do projeto</h2>
                <label class="st-filter">
                    <x-cm-icon name="search"/>
                    <input type="search" aria-label="Filtrar setores e equipes" placeholder="Filtrar setor ou equipe" x-model="query">
                </label>
            </header>
            <p>As barras indicam o esforço estimado da equipe, de 1 a 4.</p>
            <ol>
                @foreach ($sets as [$icon, $section, $team, $effort, $scenario, $actions])
                    <li x-show="$el.dataset.key.includes(query.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''))"
                        data-key="{{ Str::lower(Str::ascii($section.' '.$team)) }}">
                        <div class="st-sector">
                            <x-cm-icon :name="$icon"/>
                            <div>
                                <h3>{{ $section }}</h3>
                                <span>{{ $team }}</span>
                            </div>
                        </div>
                        <span class="st-level" aria-label="Esforço estimado {{ $effort }} de 4" role="img" title="Esforço estimado {{ $effort }} de 4">
                            @for($i = 1; $i <= 4; $i++)
                                <i @if($i <= $effort) class="st-lit" @endif></i>
                            @endfor
                        </span>
                        <p>{{ $scenario }}</p>
                        <div class="st-actions">
                            @foreach ($actions as $label => $action)
                                @if($action === 'open-search')
                                    <button class="st-link" onclick="Livewire.dispatch('open-search')">{{ $label }}</button>
                                @elseif($action === 'logout')
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button class="st-link">{{ $label }}</button>
                                    </form>
                                @else
                                    <a class="st-link" href="{{ $action }}">{{ $label }}</a>
                                @endif
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="st-zero">Nenhum setor encontrado. <button class="st-link" @click="query = ''">Limpar busca</button></p>
        </div>

        <details class="st-release">
            <summary>Como desligar o modo dev</summary>
            <p>Defina <code>CINEMANSO_STUDIO=false</code> e execute <code>php artisan config:clear</code> e <code>php artisan route:clear</code>. Antes de publicar, use <code>APP_ENV=production</code> e confira as migrações do banco normal. Confirme que <code>/studio</code> retorna 404. A amostra permanece em <code>database/studio.sqlite</code>, separada do banco normal.</p>
        </details>
    </div>
</x-layouts.app>
