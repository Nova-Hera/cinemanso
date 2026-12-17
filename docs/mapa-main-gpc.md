# Cinemanso · Mapa da GPC e da main

**Fotografia do GitHub em 17/12/2026.** A `main` em [`b7e7704`](https://github.com/Nova-Hera/cinemanso/commit/b7e7704072c19156be7244a22cac9c5f354fb584) contém a GPC 0.1 de [`0822a97`](https://github.com/Nova-Hera/cinemanso/commit/0822a971d4c34ddb5d98fb1aca5787930d4dcabf) e mais quatro commits. A referência remota de `Gem-Prime's-Cut` estava em [`0822a97`](https://github.com/Nova-Hera/cinemanso/commit/0822a971d4c34ddb5d98fb1aca5787930d4dcabf) na consulta. Este inventário usa somente os commits indicados e exclui o trabalho local posterior.

**O que foi incorporado.** O histórico linear comprova a entrada da GPC na `main`. O seletor manteve o design GPC disponível pela coroa e definiu o Clássico como padrão na ausência de preferência ou configuração explícita. O histórico por si só não comprova uma aprovação formal de design, a conclusão do deploy ou a configuração do site em produção.

## Linha do tempo

A base é [`bdc9999`](https://github.com/Nova-Hera/cinemanso/commit/bdc9999fcd93d8f981d2f25effb98036e3c72b10) de 12/12/2026. Cada linha abaixo compara um commit com o seu pai direto. Os valores de linhas excluem binários.

| Sigla | Data | Commit e mudança | Arquivos | Criados | Alterados | Linhas + | Linhas − |
|---|---|---|---:|---:|---:|---:|---:|
| GPC | 15/12 | [`0822a97`](https://github.com/Nova-Hera/cinemanso/commit/0822a971d4c34ddb5d98fb1aca5787930d4dcabf) · Cinemanso (GPC) V. 0.1 | 97 | 50 | 47 | 4.885 | 2.039 |
| Fronts | 16/12 | [`551f66a`](https://github.com/Nova-Hera/cinemanso/commit/551f66a89bee11835cb9fe33153f1e7a16a1b8c9) · Dois fronts | 47 | 39 | 8 | 3.949 | 6 |
| Moda | 16/12 | [`b156fa1`](https://github.com/Nova-Hera/cinemanso/commit/b156fa195a3059b6660a3490a9d2a93cc6f99388) · Ponto-e-vírgula na moda | 1 | 0 | 1 | 1 | 1 |
| Banco | 16/12 | [`2eca92e`](https://github.com/Nova-Hera/cinemanso/commit/2eca92ecf4587c4ce438a6b8273f79b8ffcb21be) · Arrumando DB | 5 | 2 | 3 | 196 | 11 |
| Dados | 16/12 | [`b7e7704`](https://github.com/Nova-Hera/cinemanso/commit/b7e7704072c19156be7244a22cac9c5f354fb584) · dados | 20 | 12 | 8 | 1.059 | 1 |

| Comparação direta | Arquivos distintos | Criados | Alterados | Linhas + | Linhas − |
|---|---:|---:|---:|---:|---:|
| [Original → GPC 0.1](https://github.com/Nova-Hera/cinemanso/compare/bdc9999fcd93d8f981d2f25effb98036e3c72b10...0822a971d4c34ddb5d98fb1aca5787930d4dcabf) | 97 | 50 | 47 | 4.885 | 2.039 |
| [GPC 0.1 → main](https://github.com/Nova-Hera/cinemanso/compare/0822a971d4c34ddb5d98fb1aca5787930d4dcabf...b7e7704072c19156be7244a22cac9c5f354fb584) | 66 | 53 | 13 | 5.205 | 19 |
| [Original → main](https://github.com/Nova-Hera/cinemanso/compare/bdc9999fcd93d8f981d2f25effb98036e3c72b10...b7e7704072c19156be7244a22cac9c5f354fb584) | **153** | **103** | **50** | **10.084** | **2.052** |

Nenhum arquivo foi excluído nos intervalos. Os totais diretos consideram cada caminho uma vez. Entre os quatro commits posteriores à GPC, `routes/web.php` e `MovieController.php` mudaram três vezes cada. `bootstrap/app.php`, `resources/js/classic.js` e `resources/views-classic/partials/head.blade.php` mudaram duas vezes. Dez caminhos já modificados pela GPC voltaram a mudar na `main`.

- `app/Http/Controllers/HomeController.php`
- `app/Http/Controllers/MovieController.php`
- `app/Http/Controllers/ReviewController.php`
- `app/Models/Movie.php`
- `bootstrap/app.php`
- `resources/js/app.js`
- `resources/views/components/layouts/app/sidebar.blade.php`
- `resources/views/partials/head.blade.php`
- `routes/web.php`
- `vite.config.js`

## O que mudou na prática

### O corte GPC

- **Descoberta.** [HomeController::index](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Controllers/HomeController.php#L12) organiza filmes, pessoas, recentes, fila e destaque. A [seleção de cartaz](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views/welcome.blade.php#L83) responde a ponteiro, toque e foco. O catálogo ganhou seletores de gênero e ordenação. A busca alcança títulos e pessoas.
- **Críticas e perfis.** [ReviewController::save](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Controllers/ReviewController.php#L58) centraliza a gravação e o tratamento da imagem. [saveProfile](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views/livewire/settings/profile.blade.php#L80) protege a troca de foto e banner. Os links antigos de críticas encaminham à âncora da ficha do filme.
- **Roleta.** [clickCenter](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Livewire/Wheel.php#L65) processa o voto. [doSpin](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Livewire/Wheel.php#L221) decide o sorteio. [refresh](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Livewire/Wheel.php#L144) envia o identificador da rodada, o ângulo e o tempo transcorrido. [spinScore](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/js/wheel-score.js#L28) calcula os instantes dos efeitos e [follow](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/js/wheel-effects.js#L63) acompanha o movimento. Os temas da GPC, o sino de Natal e os efeitos da roleta ficam em módulos próprios.
- **Estúdio.** O atalho inicia a preparação com [studio:prepare](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Console/Commands/PrepareStudio.php#L13). [ProtectStudio](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Middleware/ProtectStudio.php#L13) verifica o acesso local. As [rotas de demonstração](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/routes/studio.php#L23) controlam a amostra, com 13 artes SVG, sessão e SQLite próprios. A migração de 14/12 completa as colunas `genres` e `streamings` ausentes e preserva o campo antigo `genre`.

### Os quatro commits seguintes

1. **Duas interfaces.** [Frontend::detect](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Support/Frontend.php#L19) escolhe `classic` ou `gpc` pelo cookie `cm_frontend` e pela opção `FRONTEND_DEFAULT`. [VoltServiceProvider::boot](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Providers/VoltServiceProvider.php#L23) dá prioridade aos arquivos clássicos e aos seus componentes Volt. A [coroa](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views/components/frontend-crown.blade.php#L6) aciona [GET /frontend/{mode}](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/routes/web.php#L10). Os testes usam GPC por padrão e têm casos específicos para o Clássico.
2. **Moda das notas.** [MovieController::show](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Controllers/MovieController.php#L17) passou a separar notas empatadas com ponto e vírgula, preservando a vírgula decimal. [modalRatings](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Models/Movie.php#L102) continua responsável pelo cálculo. Quatro ou mais modas recebem o texto “Multimodal”.
3. **Gêneros e rankings.** O modelo passou a gravar com `json:unicode`. [canonicalGenre](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Models/Movie.php#L47) reconhece grafias e partes de nomes compostos. [canonicalGenres](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Models/Movie.php#L69) trata listas, texto e JSON com mais de uma codificação. [hasGenre](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Models/Movie.php#L87) alimenta o filtro e a contagem por gênero em PHP. A [migração de 16/12](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/database/migrations/2026_12_16_000001_normalize_movie_genres.php#L21) salva os valores anteriores na tabela `movies_genres_backup` antes da normalização. `GenreEncodingTest` cobre filtros, rankings, codificação, cópia e restauração.

4. **Métricas de uso.** [TrackVisitor](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Middleware/TrackVisitor.php#L14) atribui um identificador persistente ao navegador. O [script de atividade](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/js/frontend-analytics.js#L3) envia sinais ao próprio Cinemanso a cada 30 segundos enquanto a aba está visível e ativa. Dois minutos sem interação suspendem a contagem, salvo quando um iframe está em foco. [FrontendAnalytics](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Support/FrontendAnalytics.php#L25) registra tempo, páginas vistas, trocas de interface, criação de críticas e mudanças de estado dos filmes. A [migração de métricas](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/database/migrations/2026_12_16_000002_create_frontend_analytics_tables.php#L15) cria `frontend_stints`, `frontend_switches` e `frontend_events`. O [painel /admin/frontends](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Http/Controllers/FrontendAnalyticsController.php#L26) exige acesso administrativo. [FrontendReport::build](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Support/FrontendReport.php#L23) compara períodos de 7, 30 ou 90 dias e o histórico completo.

Na versão registrada em `b7e7704`, a atividade de um navegador pode ser associada a uma conta. Isso afeta a interpretação das métricas em dispositivos compartilhados. Não é possível concluir quantas pessoas usaram ou preferiram cada versão pelo histórico do Git.

### Onde as interfaces ainda diferem nessa main

A comparação dos identificadores de conteúdo do Git confirmou **30 dos 32 arquivos Blade clássicos idênticos** aos correspondentes de `bdc9999`. As exceções são o cabeçalho lateral, com a coroa, e `partials/head.blade.php`, com recursos próprios e identificação do Estúdio e da interface ativa. Os 22 arquivos restantes dos 54 originais continuam iguais no diretório compartilhado. O jingle clássico corresponde ao arquivo original. Na árvore `resources/views/`, depois da GPC, foram alterados o cabeçalho lateral e `partials/head.blade.php`. Foram acrescentados a coroa e o painel administrativo.

| Área | Evidência na main | Consequência a verificar |
|---|---|---|
| Tempo do giro | [Servidor de 16 s](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/app/Livewire/Wheel.php#L32) e [Clássico com som em 8 s e revelação em 10 s](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/livewire/wheel.blade.php#L28) | A mesma rodada pode ser revelada seis segundos antes no Clássico. A [GPC com movimento reduzido](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views/livewire/wheel.blade.php#L132) usa 250 ms. |
| Moda no catálogo | [Clássico usa countBy](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/movies/index.blade.php#L51) e [ordenação usa modalRatings](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/routes/web.php#L53) | Conferir notas decimais e empates entre o valor exibido e o critério de ordenação. |
| Filmes antigos | [Validação clássica](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/livewire/edit-movie-modal.blade.php#L55) aceita somente o catálogo fixo de gêneros | Um rótulo antigo preservado pela normalização pode bloquear uma edição. |
| Perfil | [Remoção da mídia anterior](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/livewire/settings/profile.blade.php#L70) durante a escrita no Clássico | Conferir a recuperação da imagem se a persistência falhar. |
| Estúdio | [Caminhos públicos de mídia](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/livewire/wheel.blade.php#L26) e [exclusão direta de filme](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/resources/views-classic/livewire/edit-movie-modal.blade.php#L87) | Conferir os recursos isolados da amostra e a proteção dos filmes usados nos testes. |
| Reversão de gêneros | [down](https://github.com/Nova-Hera/cinemanso/blob/b7e7704072c19156be7244a22cac9c5f354fb584/database/migrations/2026_12_16_000001_normalize_movie_genres.php#L51) restaura o primeiro valor salvo por filme | Uma reversão pode sobrescrever edições feitas após a migração. |

O intervalo GPC → main manteve os arquivos de implantação, os fluxos do GitHub Actions, os manifestos e os arquivos de trava do Composer e do npm. Esses dados descrevem o código versionado. A execução em banco e os testes de interface precisam de validação independente.

## Contagem por setor

Cada arquivo aparece em um único setor. Os componentes específicos de `views-classic` ficam no setor Clássico. Componentes compartilhados, rotas gerais e configuração do Vite ficam em Navegação. Os testes ficam agrupados, inclusive os de áudio e métricas. O setor de métricas reúne os componentes exclusivos do painel e da coleta.

| Setor | Original → GPC | GPC → main | Original → main |
|---|---:|---:|---:|
| Clássico e troca de versão | 0 | 40 | 40 |
| Estúdio e amostra | 24 | 0 | 24 |
| Roleta e áudio | 13 | 0 | 13 |
| Catálogo, destaques e busca | 16 | 4 | 17 |
| Comunidade, conta e sala | 24 | 1 | 24 |
| Testes | 7 | 4 | 11 |
| Navegação, recursos compartilhados e configuração | 13 | 6 | 13 |
| Métricas e painel administrativo | 0 | 11 | 11 |
| **Total** | **97** | **66** | **153** |

## Inventário por arquivo

**A** indica criação, **M** alteração e **D** exclusão. Cada célula informa o estado e a quantidade de linhas adicionadas e removidas. Um travessão indica ausência de mudança. O PNG da coroa tem 797 bytes e aparece como binário. As colunas **GPC**, **Fronts**, **Moda**, **Banco** e **Dados** seguem a ordem da linha do tempo. A coluna **Saldo** compara o original diretamente com a `main`.

### Clássico e troca de versão · 40

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `app/Providers/VoltServiceProvider.php` | — | M +17/−4 | — | — | — | M +17/−4 |
| `app/Support/Frontend.php` | — | A +45/−0 | — | — | — | A +45/−0 |
| `config/app.php` | — | M +3/−0 | — | — | — | M +3/−0 |
| `public/images/gpc-crown.png` | — | A binário | — | — | — | A binário |
| `resources/css/classic.css` | — | A +165/−0 | — | — | — | A +165/−0 |
| `resources/js/classic-xmas-jingle.js` | — | A +98/−0 | — | — | — | A +98/−0 |
| `resources/js/classic.js` | — | A +4/−0 | — | — | M +1/−0 | A +5/−0 |
| `resources/views-classic/components/app-logo.blade.php` | — | A +13/−0 | — | — | — | A +13/−0 |
| `resources/views-classic/components/auth-header.blade.php` | — | A +9/−0 | — | — | — | A +9/−0 |
| `resources/views-classic/components/layouts/app.blade.php` | — | A +5/−0 | — | — | — | A +5/−0 |
| `resources/views-classic/components/layouts/app/sidebar.blade.php` | — | A +618/−0 | — | — | — | A +618/−0 |
| `resources/views-classic/components/layouts/auth/simple.blade.php` | — | A +22/−0 | — | — | — | A +22/−0 |
| `resources/views-classic/components/movie-card.blade.php` | — | A +77/−0 | — | — | — | A +77/−0 |
| `resources/views-classic/components/review-editor.blade.php` | — | A +223/−0 | — | — | — | A +223/−0 |
| `resources/views-classic/components/review-image.blade.php` | — | A +7/−0 | — | — | — | A +7/−0 |
| `resources/views-classic/components/settings/layout.blade.php` | — | A +20/−0 | — | — | — | A +20/−0 |
| `resources/views-classic/components/user-card.blade.php` | — | A +27/−0 | — | — | — | A +27/−0 |
| `resources/views-classic/dashboard.blade.php` | — | A +42/−0 | — | — | — | A +42/−0 |
| `resources/views-classic/livewire/auth/confirm-password.blade.php` | — | A +58/−0 | — | — | — | A +58/−0 |
| `resources/views-classic/livewire/auth/forgot-password.blade.php` | — | A +49/−0 | — | — | — | A +49/−0 |
| `resources/views-classic/livewire/auth/login.blade.php` | — | A +127/−0 | — | — | — | A +127/−0 |
| `resources/views-classic/livewire/auth/register.blade.php` | — | A +113/−0 | — | — | — | A +113/−0 |
| `resources/views-classic/livewire/auth/reset-password.blade.php` | — | A +116/−0 | — | — | — | A +116/−0 |
| `resources/views-classic/livewire/edit-movie-modal.blade.php` | — | A +190/−0 | — | — | — | A +190/−0 |
| `resources/views-classic/livewire/new-movie-modal.blade.php` | — | A +322/−0 | — | — | — | A +322/−0 |
| `resources/views-classic/livewire/search-modal.blade.php` | — | A +119/−0 | — | — | — | A +119/−0 |
| `resources/views-classic/livewire/settings/appearance.blade.php` | — | A +19/−0 | — | — | — | A +19/−0 |
| `resources/views-classic/livewire/settings/delete-user-form.blade.php` | — | A +58/−0 | — | — | — | A +58/−0 |
| `resources/views-classic/livewire/settings/password.blade.php` | — | A +78/−0 | — | — | — | A +78/−0 |
| `resources/views-classic/livewire/settings/profile.blade.php` | — | A +234/−0 | — | — | — | A +234/−0 |
| `resources/views-classic/livewire/wheel.blade.php` | — | A +223/−0 | — | — | — | A +223/−0 |
| `resources/views-classic/movies/index.blade.php` | — | A +69/−0 | — | — | — | A +69/−0 |
| `resources/views-classic/movies/show.blade.php` | — | A +318/−0 | — | — | — | A +318/−0 |
| `resources/views-classic/neko/neko.blade.php` | — | A +60/−0 | — | — | — | A +60/−0 |
| `resources/views-classic/partials/head.blade.php` | — | A +27/−0 | — | — | M +1/−0 | A +28/−0 |
| `resources/views-classic/partials/settings-heading.blade.php` | — | A +5/−0 | — | — | — | A +5/−0 |
| `resources/views-classic/reviews/edit.blade.php` | — | A +59/−0 | — | — | — | A +59/−0 |
| `resources/views-classic/users/show.blade.php` | — | A +148/−0 | — | — | — | A +148/−0 |
| `resources/views-classic/welcome.blade.php` | — | A +30/−0 | — | — | — | A +30/−0 |
| `resources/views/components/frontend-crown.blade.php` | — | A +37/−0 | — | — | — | A +37/−0 |

### Estúdio e amostra · 24

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `Abrir-Estudio.cmd` | A +38/−0 | — | — | — | — | A +38/−0 |
| `app/Console/Commands/PrepareStudio.php` | A +54/−0 | — | — | — | — | A +54/−0 |
| `app/Http/Controllers/StudioController.php` | A +71/−0 | — | — | — | — | A +71/−0 |
| `app/Http/Middleware/ProtectStudio.php` | A +56/−0 | — | — | — | — | A +56/−0 |
| `app/Support/Studio.php` | A +54/−0 | — | — | — | — | A +54/−0 |
| `app/Support/StudioFixtures.php` | A +116/−0 | — | — | — | — | A +116/−0 |
| `config/database.php` | M +9/−1 | — | — | — | — | M +9/−1 |
| `config/studio.php` | A +7/−0 | — | — | — | — | A +7/−0 |
| `resources/css/studio.css` | A +111/−0 | — | — | — | — | A +111/−0 |
| `resources/studio/art/a-origem.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/blade-runner.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/coraline.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/duna.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/interestelar.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/la-la-land.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/matrix.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/o-grande-hotel-budapeste.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/o-show-de-truman.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/parasita.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/ratatouille.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/shrek.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/studio/art/whiplash.svg` | A +6/−0 | — | — | — | — | A +6/−0 |
| `resources/views/studio/index.blade.php` | A +133/−0 | — | — | — | — | A +133/−0 |
| `routes/studio.php` | A +30/−0 | — | — | — | — | A +30/−0 |

### Roleta e áudio · 13

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `app/Livewire/Wheel.php` | M +60/−13 | — | — | — | — | M +60/−13 |
| `resources/css/adaptation.css` | A +70/−0 | — | — | — | — | A +70/−0 |
| `resources/css/seasons.css` | A +104/−0 | — | — | — | — | A +104/−0 |
| `resources/css/wheel.css` | A +125/−0 | — | — | — | — | A +125/−0 |
| `resources/js/echo.js` | M +1/−1 | — | — | — | — | M +1/−1 |
| `resources/js/wheel-effects.js` | A +162/−0 | — | — | — | — | A +162/−0 |
| `resources/js/wheel-score.js` | A +183/−0 | — | — | — | — | A +183/−0 |
| `resources/js/xmas-jingle.js` | M +16/−6 | — | — | — | — | M +16/−6 |
| `resources/views/components/wheel/adaptation.blade.php` | A +59/−0 | — | — | — | — | A +59/−0 |
| `resources/views/components/wheel/moonlight.blade.php` | A +27/−0 | — | — | — | — | A +27/−0 |
| `resources/views/components/wheel/scenes.blade.php` | A +46/−0 | — | — | — | — | A +46/−0 |
| `resources/views/components/wheel/themes.blade.php` | A +21/−0 | — | — | — | — | A +21/−0 |
| `resources/views/livewire/wheel.blade.php` | M +336/−180 | — | — | — | — | M +336/−180 |

### Catálogo, destaques e busca · 17

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `app/Http/Controllers/HomeController.php` | M +9/−8 | M +12/−1 | — | — | — | M +18/−6 |
| `app/Http/Controllers/MovieController.php` | M +6/−29 | — | M +1/−1 | M +6/−8 | M +1/−0 | M +13/−37 |
| `app/Models/Movie.php` | M +13/−0 | — | — | M +53/−1 | — | M +66/−1 |
| `database/migrations/2026_12_14_000001_complete_movie_metadata.php` | A +38/−0 | — | — | — | — | A +38/−0 |
| `database/migrations/2026_12_16_000001_normalize_movie_genres.php` | — | — | — | A +61/−0 | — | A +61/−0 |
| `resources/css/catalog.css` | A +194/−0 | — | — | — | — | A +194/−0 |
| `resources/css/filters.css` | A +85/−0 | — | — | — | — | A +85/−0 |
| `resources/css/spotlight.css` | A +85/−0 | — | — | — | — | A +85/−0 |
| `resources/views/components/catalog-filter.blade.php` | A +131/−0 | — | — | — | — | A +131/−0 |
| `resources/views/components/film-art.blade.php` | A +16/−0 | — | — | — | — | A +16/−0 |
| `resources/views/components/movie-card.blade.php` | M +27/−67 | — | — | — | — | M +27/−67 |
| `resources/views/livewire/edit-movie-modal.blade.php` | M +50/−21 | — | — | — | — | M +50/−21 |
| `resources/views/livewire/new-movie-modal.blade.php` | M +16/−17 | — | — | — | — | M +16/−17 |
| `resources/views/livewire/search-modal.blade.php` | M +40/−71 | — | — | — | — | M +40/−71 |
| `resources/views/movies/index.blade.php` | M +60/−58 | — | — | — | — | M +60/−58 |
| `resources/views/movies/show.blade.php` | M +110/−301 | — | — | — | — | M +110/−301 |
| `resources/views/welcome.blade.php` | M +132/−25 | — | — | — | — | M +132/−25 |

### Comunidade, conta e sala · 24

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `app/Http/Controllers/ReviewController.php` | M +81/−45 | — | — | — | M +4/−1 | M +84/−45 |
| `resources/css/community.css` | A +279/−0 | — | — | — | — | A +279/−0 |
| `resources/views/components/auth-header.blade.php` | M +5/−9 | — | — | — | — | M +5/−9 |
| `resources/views/components/auth-panorama.blade.php` | A +64/−0 | — | — | — | — | A +64/−0 |
| `resources/views/components/cm-avatar.blade.php` | A +13/−0 | — | — | — | — | A +13/−0 |
| `resources/views/components/layouts/auth/simple.blade.php` | M +12/−13 | — | — | — | — | M +12/−13 |
| `resources/views/components/review-editor.blade.php` | M +22/−10 | — | — | — | — | M +22/−10 |
| `resources/views/components/review-image.blade.php` | M +2/−2 | — | — | — | — | M +2/−2 |
| `resources/views/components/settings/layout.blade.php` | M +18/−18 | — | — | — | — | M +18/−18 |
| `resources/views/components/user-card.blade.php` | M +10/−25 | — | — | — | — | M +10/−25 |
| `resources/views/livewire/auth/confirm-password.blade.php` | M +2/−2 | — | — | — | — | M +2/−2 |
| `resources/views/livewire/auth/forgot-password.blade.php` | M +4/−4 | — | — | — | — | M +4/−4 |
| `resources/views/livewire/auth/login.blade.php` | M +9/−2 | — | — | — | — | M +9/−2 |
| `resources/views/livewire/auth/register.blade.php` | M +2/−2 | — | — | — | — | M +2/−2 |
| `resources/views/livewire/auth/reset-password.blade.php` | M +1/−1 | — | — | — | — | M +1/−1 |
| `resources/views/livewire/settings/appearance.blade.php` | M +26/−5 | — | — | — | — | M +26/−5 |
| `resources/views/livewire/settings/delete-user-form.blade.php` | M +7/−7 | — | — | — | — | M +7/−7 |
| `resources/views/livewire/settings/password.blade.php` | M +1/−1 | — | — | — | — | M +1/−1 |
| `resources/views/livewire/settings/profile.blade.php` | M +96/−61 | — | — | — | — | M +96/−61 |
| `resources/views/neko/neko.blade.php` | M +70/−39 | — | — | — | — | M +70/−39 |
| `resources/views/partials/settings-heading.blade.php` | M +4/−5 | — | — | — | — | M +4/−5 |
| `resources/views/reviews/edit.blade.php` | M +6/−58 | — | — | — | — | M +6/−58 |
| `resources/views/reviews/form.blade.php` | A +19/−0 | — | — | — | — | A +19/−0 |
| `resources/views/users/show.blade.php` | M +71/−134 | — | — | — | — | M +71/−134 |

### Testes · 11

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `phpunit.xml` | — | M +1/−0 | — | — | — | M +1/−0 |
| `tests/Feature/ClassicFrontendTest.php` | — | A +67/−0 | — | — | — | A +67/−0 |
| `tests/Feature/FrontendAnalyticsTest.php` | — | — | — | — | A +130/−0 | A +130/−0 |
| `tests/Feature/GenreEncodingTest.php` | — | — | — | A +73/−0 | — | A +73/−0 |
| `tests/Feature/LegacyMovieMetadataTest.php` | A +96/−0 | — | — | — | — | A +96/−0 |
| `tests/Feature/ReviewImageTest.php` | A +137/−0 | — | — | — | — | A +137/−0 |
| `tests/Feature/Settings/ProfileMediaTest.php` | A +86/−0 | — | — | — | — | A +86/−0 |
| `tests/Feature/WheelTest.php` | M +50/−0 | — | — | — | — | M +50/−0 |
| `tests/StudioSmoke.php` | A +138/−0 | — | — | — | — | A +138/−0 |
| `tests/wheel-effects.test.js` | A +219/−0 | — | — | — | — | A +219/−0 |
| `tests/wheel-score.test.js` | A +77/−0 | — | — | — | — | A +77/−0 |

### Navegação, recursos compartilhados e configuração · 13

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `README.md` | M +73/−1 | — | — | — | — | M +73/−1 |
| `bootstrap/app.php` | M +2/−0 | M +3/−0 | — | — | M +7/−0 | M +12/−0 |
| `resources/css/app.css` | M +10/−104 | — | — | — | — | M +10/−104 |
| `resources/css/cinema.css` | A +72/−0 | — | — | — | — | A +72/−0 |
| `resources/js/app.js` | M +2/−0 | — | — | — | M +1/−0 | M +3/−0 |
| `resources/views/components/app-logo.blade.php` | M +8/−10 | — | — | — | — | M +8/−10 |
| `resources/views/components/cm-icon.blade.php` | A +25/−0 | — | — | — | — | A +25/−0 |
| `resources/views/components/layouts/app.blade.php` | M +1/−3 | — | — | — | — | M +1/−3 |
| `resources/views/components/layouts/app/sidebar.blade.php` | M +52/−612 | M +1/−0 | — | — | — | M +53/−612 |
| `resources/views/dashboard.blade.php` | M +16/−40 | — | — | — | — | M +16/−40 |
| `resources/views/partials/head.blade.php` | M +12/−2 | — | — | — | M +1/−0 | M +13/−2 |
| `routes/web.php` | M +5/−25 | M +10/−0 | — | M +3/−2 | M +11/−0 | M +29/−27 |
| `vite.config.js` | M +1/−1 | M +1/−1 | — | — | — | M +1/−1 |

### Métricas e painel administrativo · 11

| Caminho no repositório | GPC | Fronts | Moda | Banco | Dados | Saldo |
|---|---:|---:|---:|---:|---:|---:|
| `app/Http/Controllers/FrontendAnalyticsController.php` | — | — | — | — | A +40/−0 | A +40/−0 |
| `app/Http/Middleware/TrackVisitor.php` | — | — | — | — | A +25/−0 | A +25/−0 |
| `app/Models/FrontendEvent.php` | — | — | — | — | A +12/−0 | A +12/−0 |
| `app/Models/FrontendStint.php` | — | — | — | — | A +23/−0 | A +23/−0 |
| `app/Models/FrontendSwitch.php` | — | — | — | — | A +19/−0 | A +19/−0 |
| `app/Support/FrontendAnalytics.php` | — | — | — | — | A +136/−0 | A +136/−0 |
| `app/Support/FrontendReport.php` | — | — | — | — | A +311/−0 | A +311/−0 |
| `app/Support/Visitor.php` | — | — | — | — | A +22/−0 | A +22/−0 |
| `database/migrations/2026_12_16_000002_create_frontend_analytics_tables.php` | — | — | — | — | A +62/−0 | A +62/−0 |
| `resources/js/frontend-analytics.js` | — | — | — | — | A +46/−0 | A +46/−0 |
| `resources/views/admin/frontends.blade.php` | — | — | — | — | A +206/−0 | A +206/−0 |

## Como reproduzir

O histórico abaixo parte de um identificador fixo, mesmo que a `main` avance. Os exemplos de comparação partem do original e chegam à última referência examinada. Para auditar qualquer etapa isolada, use os dois identificadores consecutivos da linha do tempo.

```sh
git log --no-merges --format="%h %p %cs %s" -6 b7e7704
git merge-base --is-ancestor 0822a97 b7e7704
git diff --name-status bdc9999 b7e7704
git diff --numstat bdc9999 b7e7704
git diff --shortstat bdc9999 b7e7704
git diff --shortstat 0822a97 b7e7704
git diff --numstat 2eca92e b7e7704
git ls-tree -r bdc9999 -- resources/views/
git ls-tree -r b7e7704 -- resources/views/ resources/views-classic/
```
