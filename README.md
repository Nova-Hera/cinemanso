# Cinemanso (GPC) V. 0.2

Aplicativo Laravel e Livewire para escolher, assistir e avaliar filmes em grupo. [Estúdio local](http://127.0.0.1:8765/studio) · [Roleta](http://127.0.0.1:8765/wheel) · [Filmes](http://127.0.0.1:8765/movies)

[Mapa da main e da GPC](docs/mapa-main-gpc.md) · [Integração e roteiro de validação](docs/integracao-gpc.md)

## Nesta versão

- A coroa ao lado do nome troca entre **Clássico** e **GPC**. Os dois usam a mesma sessão e o mesmo catálogo. Salve edições antes da troca.
- Na GPC, selecione **Imperador** na coroa ou em **Aparência** para usar preto, verde e dourado. Volte a **Cinema** para recuperar sua preferência de luminosidade.
- [Avaliações de Blade Runner](http://127.0.0.1:8765/movies/blade-runner#avaliacoes) mostra cartões com link direto, ordenação por data ou nota e leitura expandida. No perfil, o cartaz leva à crítica.
- O destaque da página inicial acompanha o último cartaz selecionado. Os filtros de gênero e ordenação ajudam a explorar o catálogo.
- A roleta sincroniza som e movimento nos temas Cinema, Imperador, Adaptação, Natal e Órbita.
- A sala compartilhada, a autenticação, os arquivos de mídia e a transmissão de eventos usam a configuração do ambiente. O estúdio local tem banco e armazenamento separados.

## Abrir a demonstração

No Windows com o projeto configurado, abra `Abrir-Estudio.cmd`. Ele verifica as dependências, prepara apenas o banco de amostra e abre o painel. Se precisar iniciar o servidor, mantenha o terminal aberto. Ctrl+C encerra o servidor iniciado nessa janela. O atalho respeita o modo escolhido no arquivo local. Se Git e Node estiverem disponíveis, consulta a `main` pública em segundo plano. Recarregue o Estúdio para conferir a data do relatório ou use `npm run check:main`. A integração é manual.

Para preparar outro ambiente local, use PHP 8.4 com PDO SQLite, Composer e Node.js 22.12 ou posterior da série 22. Com as dependências dos arquivos de trava instaladas e a chave local do Laravel configurada, defina `APP_ENV=local` e `CINEMANSO_STUDIO=true` no arquivo local `.env`. Não use chaves ou conexões de produção.

```sh
php artisan config:clear
php artisan route:clear
php artisan studio:prepare
npm run build
php artisan serve --host=127.0.0.1 --port=8765
```

O botão **Dev** abre o painel com atalhos, tarefas de verificação e esforço por setor. **Entrar como TesteLocal** preserva a rodada atual. **Preparar nove filmes** começa uma rodada com dois convidados simulados. **Ver sala vazia** verifica o primeiro acesso. **Reiniciar roleta** volta à seleção inicial de nove títulos. Os três cenários limpam votos e histórico da amostra compartilhada. Filmes extras e críticas permanecem no catálogo de demonstração.

## Temas e som da roleta

O botão de paleta muda o cenário, as cores e os efeitos de áudio somente neste navegador. Em **Automático**, a roleta acompanha **Imperador** quando essa paleta está ativa. Na paleta Cinema, segue `CHRISTMAS_THEME=auto` pelo horário de São Paulo. O Natal começa em 1º de dezembro e termina no fim do dia 6 de janeiro. Fora desse intervalo entra o Cinema. Os valores `on` e `off` forçam o calendário ligado ou desligado. A escolha manual da roleta tem prioridade sobre o calendário e não muda a decoração do restante do site.

| Cenário | Som |
| --- | --- |
| Cinema | Mantém o acorde de quatro notas (B), mesmo se houver um MP3. |
| Imperador | O ponteiro bate nos 24 pinos do aro. Oito estalos gravados de uma roleta de prêmios acompanham a aceleração e a parada do disco. A trava dispara um estrondo sônico e uma cauda de trovão de três segundos. [Créditos](public/audio/imperador.txt). |
| Adaptação | Usa o giro original (A) de `public/storage/spin.mp3`. Se o arquivo não estiver disponível, toca três notas graves. |
| Natal | Usa os sinos sintetizados originais. A música de fundo é opcional e depende de `public/storage/caramelldansen-christmas.mp3`. |
| Órbita | Usa notas sintetizadas próprias. |

No estúdio local, o tema Adaptação dá preferência a `storage/app/studio/audio/spin.mp3`. A rota desse arquivo só existe com o estúdio ativo. O efeito começa 770 ms antes do resultado e o aro avança um oitavo de volta nos últimos 510 ms. O movimento do aro é decorativo e independe da seleção do filme.

Cada divisão toca um efeito sincronizado com o ponteiro. Cada volta acrescenta um acento à sequência. O Cinema usa o mecanismo de um projetor e cordas dedilhadas. Em Adaptação, madeira e bronze acompanham o tambor grave. No Natal, os guizos respondem à celesta. Em Órbita, pulsos de rádio se alternam entre os canais de áudio. O som de movimento diminui antes do efeito final. O navegador mistura as cinco trilhas de movimento com Web Audio. Trocar o tema ou reativar o som no meio de um giro mantém a posição do disco.

No Imperador, o Vite empacota `resources/audio/imperador.mp3`. A roleta busca o arquivo de áudio no próprio site e usa uma simulação mecânica como reserva se a gravação estiver indisponível ou ainda carregando. O silêncio antes da parada separa o último estalo do estrondo. Ao ocultar a aba, a trilha para e o impacto não se repete na volta. Os créditos também ficam em **Como funciona**.

O botão de som controla o giro, o efeito final e a música. A preferência é local. Em movimento normal o giro leva 16 segundos e percorre 12 voltas completas mais o ajuste ao setor escolhido. Com movimento reduzido, uma transição de opacidade preserva o tempo do sorteio sem as voltas e sem o impacto da corrente. Para conferir o retorno à sala, recarregue no meio de um giro e verifique o mesmo resultado.

## Matriz de operação

| Setor | Equipe responsável | Esforço relativo | Critério para validar |
| --- | --- | --- | --- |
| Roleta | Movimento e presença | 4/4 | Dois convidados prontos. Durante o giro, o título não aparece antes da parada. Ponteiro, cartão e histórico coincidem. Próxima remove o vencedor do disco. |
| Início e busca | Descoberta | 2/4 | Alternar cartazes com o mouse, toque e setas. Verificar título, descrição e destino de Ver filme. Conferir busca e recentes. |
| Catálogo e ficha | Curadoria | 3/4 | Buscar um gênero sem acentos e combinar situação, gênero e ordenação. Conferir cadastro e edição manual. |
| Avaliações | Crítica e dados | 3/4 | Publicar e editar uma nota decimal na amostra. Conferir média, mediana e moda. |
| Perfis e preferências | Comunidade | 2/4 | Alternar tema e visitar duas pessoas sem perder a navegação. |
| Sala | Exibição | 3/4 | Reproduzir, pausar e buscar posição na prévia local. Validar Neko separadamente quando houver ambiente próprio. |
| Acesso e conta | Operações | 3/4 | Testar cadastro fictício, entrada, saída e formulários. Não há entrega de e-mails no estúdio. |

A prioridade combina impacto visual, frequência de uso e risco técnico. O nível 4 reúne sincronização, sorteio, animação, estados concorrentes e acessibilidade. O nível 3 envolve dados, integrações ou mudanças de estado. O nível 2 concentra navegação e apresentação.

## Sair do modo dev

Pare o servidor de desenvolvimento, defina `CINEMANSO_STUDIO=false` e limpe configuração e rotas. Antes de usar um banco anterior à reformulação, faça backup e aplique as migrações pendentes no ambiente escolhido. Revise a normalização dos gêneros, o backup dos valores anteriores e a criação das tabelas de métricas. As métricas dependem de `FRONTEND_ANALYTICS=true` e permanecem inativas no Estúdio. Desligar o modo não migra a amostra para o banco normal.

Para publicar futuramente, use `APP_ENV=production`, `APP_DEBUG=false`, com o estúdio desativado e configuração gerada no próprio ambiente de destino. Mantenha a raiz HTTP em `public/`. Exclua `.env`, bancos locais, uploads e caches de desenvolvimento do pacote de entrega. Confirme que `/studio` retorna 404, que o botão Dev sumiu e que o catálogo não exibe dados da amostra. As tarefas de migração e sincronização de IMDb ficam na CLI. O antigo atalho HTTP de manutenção foi removido.

## Verificações descartáveis

```sh
node --test tests/wheel-effects.test.js tests/wheel-score.test.js tests/check-main.test.mjs
php tests/StudioSmoke.php on
php tests/StudioSmoke.php off
php tests/StudioSmoke.php production
```

Os testes de áudio simulam a API Web Audio, incluindo a ausência de MP3, o controle de silêncio e as curvas de velocidade. Os testes PHP do estúdio criam uma base temporária. A simulação de produção só verifica se o painel permanece desativado. Ela não publica o site.
