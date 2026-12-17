# Cinemanso · Integração da GPC 0.2

**Revisão de 17/12/2026** · [Histórico e inventário dos commits](mapa-main-gpc.md) · [Demonstração local](http://127.0.0.1:8765/studio)

A referência da `main` conferida é `b7e7704072c19156be7244a22cac9c5f354fb584`. A branch remota `Gem-Prime's-Cut` estava em `0822a97`. A GPC 0.2 incorpora esses quatro commits da `main` e reúne as alterações descritas abaixo. O histórico comprova que a GPC entrou na main. Não confirma aprovação formal nem o que está ativo no servidor público.

## Roteiro de cinco minutos

1. Entre como **TesteLocal** no [Estúdio](http://127.0.0.1:8765/studio) para preservar a rodada da amostra. **Preparar nove filmes** serve para começar outra simulação e limpa os votos e os sorteios da amostra.
2. Abra a coroa ao lado da marca. Na GPC, escolha **Imperador**. No [início](http://127.0.0.1:8765/), passe o cursor em um cartaz lateral e saia do grupo. Título, sinopse e destino de **Ver filme** devem permanecer no último cartaz.
3. Em [Blade Runner](http://127.0.0.1:8765/movies/blade-runner#avaliacoes), alterne entre recentes, maiores e menores notas. Clique no elo de uma crítica e abra o perfil. O link **Ver na ficha** deve voltar ao mesmo autor. **Ler mais** aparece quando o texto ocupa mais de oito linhas.
4. Na [roleta](http://127.0.0.1:8765/wheel), escolha **Automático** ou **Imperador**. Com a sala pronta, gire. Ponteiro e cartão devem coincidir. Alterne a versão pela coroa e confira se o filme é o mesmo. O retorno à GPC deve recuperar a paleta.
5. Selecione **Cinema** para restaurar a luminosidade anterior. Volte ao Estúdio e confira a hora da consulta da main.

## O que mudou em relação à main

| Área | Como funciona e onde revisar |
| --- | --- |
| Escolha da versão | `Frontend`, `InterfaceController` e `frontend-crown.blade.php` mantêm o cookie de versão `cm_frontend` usado na main. O formulário usa POST com CSRF e preserva caminho, filtros e âncora. O antigo GET `/frontend/{mode}` aceita os dois modos e limita o retorno ao próprio site. Salve rascunhos antes de trocar. |
| Clássico | `CinemaMode` escolhe a apresentação na criação de cada view. Há 28 modelos em `resources/views-classic`. Os componentes de edição e imagem da avaliação e os dois modais de filme são compartilhados com a GPC. O mesmo código PHP processa os formulários Volt. |
| Preferências | Sem cookie, o padrão é Clássico fora do Estúdio e GPC no Estúdio, salvo `FRONTEND_DEFAULT` explícito. `cm_gpc_palette` guarda a paleta separadamente. O atributo da paleta vem no HTML de cada página para sobreviver a `wire:navigate`. O Clássico mantém a própria aparência. |
| Catálogo e avaliações | Foram incorporados os gêneros normalizados, os rankings e a separação de modas empatadas por ponto e vírgula. `RecentEntries` preserva a ordem dos recentes de filmes e pessoas. `review-card.blade.php` e `reviews.css` atendem ficha e perfil, incluindo formatação, imagens e notas sem comentário. A ordenação da ficha só muda a apresentação. |
| Roleta | `Wheel.php` fornece o mesmo intervalo de 16 s às duas interfaces e preserva o voto do mesmo usuário na troca imediata dentro da janela de presença de 12 s. A troca recupera o tempo decorrido e respeita resultados já dispensados. O desenho da roda não decide o vencedor. |
| Imperador | `emperor.css`, `emperor-wheel.css` e `components/wheel/emperor.blade.php` desenham a coroa, os louros e os 48 elos. `emperor-audio.js` separa os oito estalos do estrondo. Os 24 pinos do disco passam pelo ponteiro a cada 15°, com deslocamento inicial de 7,5°. A distribuição dos filmes continua independente desses contatos. `wheel-score.js` e `wheel-effects.js` sincronizam o áudio e oferecem síntese de reserva. [Créditos](../public/audio/imperador.txt). O fim real da animação dispara o recuo e o impacto. A escolha manual de cenário prevalece. Em Automático, Imperador prevalece sobre o calendário. A decoração de Natal continua sazonal. |
| Métricas | `FRONTEND_ANALYTICS` fica desligado por padrão. O Estúdio bloqueia a coleta. Fora dele, quando ativado, `/admin/frontends` exige autenticação e administrador. O aviso de atividade exige CSRF. As trocas de paleta não contam como troca de versão. Mudanças de conta separam os períodos de uso. |
| Operação | Cadastro, busca, perfil, edição, imagens, autenticação e sala mantêm o backend compartilhado. A sala local tem prévia isolada. A antiga rota de manutenção `/setup-imdb-secret` continua removida. Operações de manutenção ficam na CLI. |

## Como acompanhar a main

O atalho inicia uma consulta de leitura ao repositório público. A tela do Estúdio lê o último relatório bem-sucedido em `storage/app/studio/main-report.json`. Recarregue a página e confira a data. Sem rede, um resultado anterior pode continuar visível. O verificador traz os objetos Git necessários sem atualizar branches, tags ou `FETCH_HEAD`. Nenhuma mudança é aplicada ao código pelo verificador.

```sh
npm run check:main -- --check
node scripts/check-main.mjs --offline --head b7e7704072c19156be7244a22cac9c5f354fb584 --check
```

O primeiro comando consulta a main e grava o relatório. O segundo compara um commit local conhecido sem substituir a consulta online. Use o SHA completo de outra referência quando necessário. Sem `--head`, o modo offline precisa de `origin/main`, que pode faltar em clones de branch única.

Com `--check`, o código 0 indica que o alvo coincide com a referência e o histórico local a contém. O código 1 indica revisão pendente ou divergência. O código 2 indica falha na consulta, comparação ou gravação. Arquivos locais editados ainda precisam de revisão mesmo com código 0.

1. Antes de integrar, salve o trabalho local e confira os commits, os caminhos em comum e o possível equivalente no Clássico. A indicação de sobreposição compara nomes de arquivos, sem interpretar a semântica do código.
2. Revise serviços, banco e migrações separadamente da interface. Em telas específicas, confira a variante em `resources/views-classic`. Mantenha uma implementação para ações compartilhadas.
3. Teste as duas versões. Só então atualize `classic_base` em `config/cinemanso.php` e repita a consulta. O novo valor deve corresponder a um commit integrado no histórico.

## Validação e limites

Em uma cópia de testes com SQLite, o build, a compilação das views e 97 testes PHP passaram com 731 verificações. Passaram também 35 testes JavaScript e os cenários do Estúdio ligado, desligado e em produção simulada. No navegador foram conferidos troca de versão, persistência da paleta, destaque por cursor, perfil, ordenação, leitura de texto longo, link direto e resultado da roleta. Foram usadas larguras de 360, 375 e 1280 px. A validação do áudio cobre chamadas, sincronização, pausa, retorno, carregamento e silêncio. Na conferência do áudio do Imperador, o giro foi renderizado com 1, 4, 9, 35 e 70 setores. A qualidade do timbre ainda depende de audição no dispositivo.

Na cópia descartável, passaram as migrações `2026_12_16_000001_normalize_movie_genres.php` e `2026_12_16_000002_create_frontend_analytics_tables.php`. A primeira conserva uma cópia dos valores em `movies_genres_backup`. A segunda cria três tabelas de métricas. Antes de publicar, confira o histórico de migrações do destino, faça backup independente e ensaie as pendências em ambiente equivalente. Uma migração já registrada não volta a rodar só porque o arquivo mudou.

O teste local não cobre MariaDB do servidor, correio real, TMDB, Reverb, Neko ou implantação. Para validar o modo público, siga [Sair do modo dev](../README.md#sair-do-modo-dev), confira a escolha inicial sem cookies e teste duas sessões reais na roleta. O inventário não identificou perda de funcionalidade de usuário nos fluxos verificados.

## Arquivos da GPC 0.2 em relação a b7e7704

O inventário inclui os dois documentos desta versão. Os quatro arquivos retirados eram cópias da camada visual do Clássico. Os formulários e a imagem da crítica usam os componentes compartilhados.

| Arquivo | Mudança |
| --- | --- |
| `Abrir-Estudio.cmd` | Alterado |
| `app/Http/Controllers/FrontendAnalyticsController.php` | Alterado |
| `app/Http/Controllers/HomeController.php` | Alterado |
| `app/Http/Controllers/InterfaceController.php` | Novo |
| `app/Http/Controllers/MovieController.php` | Alterado |
| `app/Http/Controllers/StudioController.php` | Alterado |
| `app/Http/Middleware/TrackVisitor.php` | Alterado |
| `app/Livewire/Wheel.php` | Alterado |
| `app/Models/Movie.php` | Alterado |
| `app/Providers/AppServiceProvider.php` | Alterado |
| `app/Providers/VoltServiceProvider.php` | Alterado |
| `app/Support/CinemaMode.php` | Novo |
| `app/Support/Frontend.php` | Alterado |
| `app/Support/FrontendAnalytics.php` | Alterado |
| `app/Support/FrontendReport.php` | Alterado |
| `app/Support/RecentEntries.php` | Novo |
| `app/View/Components/RichText.php` | Alterado |
| `bootstrap/app.php` | Alterado |
| `config/app.php` | Alterado |
| `config/cinemanso.php` | Novo |
| `database/migrations/2026_12_16_000001_normalize_movie_genres.php` | Alterado |
| `docs/integracao-gpc.md` | Novo |
| `docs/mapa-main-gpc.md` | Novo |
| `package.json` | Alterado |
| `public/audio/imperador.txt` | Novo |
| `README.md` | Alterado |
| `resources/audio/imperador.mp3` | Novo |
| `resources/css/app.css` | Alterado |
| `resources/css/catalog.css` | Alterado |
| `resources/css/classic.css` | Alterado |
| `resources/css/community.css` | Alterado |
| `resources/css/emperor-wheel.css` | Novo |
| `resources/css/emperor.css` | Novo |
| `resources/css/interface.css` | Novo |
| `resources/css/reviews.css` | Novo |
| `resources/css/screen.css` | Novo |
| `resources/css/studio.css` | Alterado |
| `resources/js/classic-xmas-jingle.js` | Alterado |
| `resources/js/emperor-audio.js` | Novo |
| `resources/js/frontend-analytics.js` | Alterado |
| `resources/js/wheel-effects.js` | Alterado |
| `resources/js/wheel-score.js` | Alterado |
| `resources/js/xmas-jingle.js` | Alterado |
| `resources/views-classic/components/layouts/app/sidebar.blade.php` | Alterado |
| `resources/views-classic/components/layouts/auth/simple.blade.php` | Alterado |
| `resources/views-classic/components/movie-card.blade.php` | Alterado |
| `resources/views-classic/components/review-editor.blade.php` | Unificado |
| `resources/views-classic/components/review-image.blade.php` | Unificado |
| `resources/views-classic/components/user-card.blade.php` | Alterado |
| `resources/views-classic/dashboard.blade.php` | Alterado |
| `resources/views-classic/livewire/auth/confirm-password.blade.php` | Alterado |
| `resources/views-classic/livewire/auth/forgot-password.blade.php` | Alterado |
| `resources/views-classic/livewire/auth/login.blade.php` | Alterado |
| `resources/views-classic/livewire/auth/register.blade.php` | Alterado |
| `resources/views-classic/livewire/auth/reset-password.blade.php` | Alterado |
| `resources/views-classic/livewire/edit-movie-modal.blade.php` | Unificado |
| `resources/views-classic/livewire/new-movie-modal.blade.php` | Unificado |
| `resources/views-classic/livewire/search-modal.blade.php` | Alterado |
| `resources/views-classic/livewire/settings/appearance.blade.php` | Alterado |
| `resources/views-classic/livewire/settings/delete-user-form.blade.php` | Alterado |
| `resources/views-classic/livewire/settings/password.blade.php` | Alterado |
| `resources/views-classic/livewire/settings/profile.blade.php` | Alterado |
| `resources/views-classic/livewire/wheel.blade.php` | Alterado |
| `resources/views-classic/movies/index.blade.php` | Alterado |
| `resources/views-classic/movies/show.blade.php` | Alterado |
| `resources/views-classic/neko/neko.blade.php` | Alterado |
| `resources/views-classic/partials/head.blade.php` | Alterado |
| `resources/views-classic/reviews/edit.blade.php` | Alterado |
| `resources/views-classic/users/show.blade.php` | Alterado |
| `resources/views/components/frontend-crown.blade.php` | Alterado |
| `resources/views/components/layouts/app/sidebar.blade.php` | Alterado |
| `resources/views/components/layouts/auth/simple.blade.php` | Alterado |
| `resources/views/components/palette-picker.blade.php` | Novo |
| `resources/views/components/review-card.blade.php` | Novo |
| `resources/views/components/wheel/crown.blade.php` | Novo |
| `resources/views/components/wheel/emperor.blade.php` | Novo |
| `resources/views/components/wheel/themes.blade.php` | Alterado |
| `resources/views/livewire/search-modal.blade.php` | Alterado |
| `resources/views/livewire/settings/appearance.blade.php` | Alterado |
| `resources/views/livewire/wheel.blade.php` | Alterado |
| `resources/views/movies/show.blade.php` | Alterado |
| `resources/views/neko/neko.blade.php` | Alterado |
| `resources/views/partials/head.blade.php` | Alterado |
| `resources/views/studio/index.blade.php` | Alterado |
| `resources/views/studio/main-report.blade.php` | Novo |
| `resources/views/studio/screen.blade.php` | Novo |
| `resources/views/users/show.blade.php` | Alterado |
| `routes/web.php` | Alterado |
| `scripts/check-main.mjs` | Novo |
| `tests/check-main.test.mjs` | Novo |
| `tests/Feature/CinemaModeTest.php` | Novo |
| `tests/Feature/FrontendAnalyticsTest.php` | Alterado |
| `tests/Feature/GenreEncodingTest.php` | Alterado |
| `tests/Feature/GpcReviewCardTest.php` | Novo |
| `tests/wheel-effects.test.js` | Alterado |
| `tests/wheel-score.test.js` | Alterado |
