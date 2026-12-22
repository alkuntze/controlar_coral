# Gestão de Coral

Sistema web para a regência e a diretoria de **um coral de igreja** gerenciarem coralistas, ensaios, repertório e celebrações.
Idioma do produto e do código voltado ao usuário: português (pt-BR).
- Textos das telas React: escritos direto em pt-BR nos componentes (sem biblioteca de i18n).
- Mensagens do Laravel (validação, login, e-mails): `lang/pt_BR` e `lang/pt_BR.json` (pacote `lucascudo/laravel-pt-br-localization`); frases novas vão para o JSON.

## Stack
- Laravel 12 (backend) + React via **Inertia** (monolito, starter kit React oficial do Laravel 12)
- PostgreSQL
- Git/GitHub

## Ambiente (Docker)
- Roda no docker-compose em `/var/www/html/004-urnau-php-community` (projeto `php-community`).
  O container `php-community-web-1` (PHP 8.2 + nginx + Node 22) monta `applications/` em `/var/www`, então o projeto fica em `/var/www/controlar_coral`.
- nginx: `docker/nginx/sites/controlar_coral.conf`, porta 8090. Banco: serviço `postgres` (PostgreSQL 14), base `controlar_coral`.
- O PHP é 8.2: **não subir para Laravel 13** (exige 8.3). O front veio do `laravel/react-starter-kit` no commit `8f79a71`, o último no Laravel 12.
- Rodar comandos dentro do container, com o uid do host, para os arquivos não ficarem com dono root:
  `docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_coral php-community-web-1 php artisan ...`
  (o mesmo vale para `composer` e `npm`).
- Site: http://localhost:8090. Front em modo dev: `npm run dev` no container (porta 5173 publicada; `server` configurado em `vite.config.ts`). Sem o dev server, usar `npm run build`.
- Administrador geral (master): `php artisan db:seed` (AdminSeeder, lê `ADMIN_*` do `.env`). Cria corais na tela Corais e entra em qualquer um.
- `storage/` e `bootstrap/cache/` precisam de escrita pelo grupo `www-data` (o php-fpm roda como www-data).
- Produção: VPS com EasyPanel, imagem do `Dockerfile` (serversideup/php 8.2, porta 8080, migrations no boot). Roteiro em [docs/implantacao.md](docs/implantacao.md).
  No build do Docker o Vite roda com `WAYFINDER_PRONTO=1` (as rotas vêm da etapa do PHP). Volume obrigatório em `storage/app`.

## Convenções do front (formulários e alertas)
- Formulários: usar `Formulario` (`resources/js/components/formulario.tsx`) no lugar do `<Form>` do Inertia.
  Ele troca o balão nativo do navegador pela mensagem em vermelho abaixo do campo, leva o foco ao primeiro erro e limpa o erro ao corrigir.
- Cada campo fica num bloco `<div>` com `<Label>`, o campo e `<InputError>`. O CSS (`resources/css/app.css`) põe o asterisco nos obrigatórios (`required`) e destaca o bloco com erro.
  Rótulo que divide a linha com outro elemento: `data-obrigatorio` no `<Label>`. Campo composto sem `name` visível: `data-campo="<nome>"`.
- Alertas e confirmações: sempre SweetAlert2 via `resources/js/lib/alertas.ts` (`confirmar`, `avisarSucesso`, `avisarErro`). Nunca `alert()`/`confirm()`.
  Mensagens `->with('sucesso'|'erro')` do backend já viram toast/modal em `FlashMessages`.
- Listas: paginar com `App\Support\Paginacao::porPagina($request)` + `->onEachSide(1)->withQueryString()` e mostrar `<Paginacao>`
  (`resources/js/components/paginacao.tsx`). Os itens por página (10/25/50/100) ficam na sessão e valem para todas as listas.
- Log do sistema: model novo que guarda dados do coral leva o trait `Auditavel` e um alias no morph map;
  operação em massa registra um resumo com `Auditoria` (ver "Log do sistema" em docs/modelo-de-dados.md).

## Vários corais e perfis de acesso (regras do código)
Detalhes em docs/modelo-de-dados.md ("Corais e isolamento" e "Perfis de acesso").
- Tabela raiz nova (que não é filha de outra) leva `coral_id` e o model usa o trait `PertenceAoCoral`. Tabela filha não leva `coral_id`.
- `exists` e consultas por id vindas do request passam pelo coral: `CoralAtual::existe('tabela')`, nunca `exists:tabela,id`. Único por coral: `Rule::unique(...)->where('coral_id', CoralAtual::exigirId())`.
- Rota autenticada nova fica no grupo com o middleware `coral` (há teste que confere).
- Autorização sempre por `$user->pode('modulo.acao')` nas policies e gates, nunca pelo nome do perfil. No front, `usePermissoes()`.
  Recorte "só o próprio naipe": `restritoAoNaipe()`, `naipeRestrito()`, `alcancaNaipe()`.
- Página pública de inscrição: rotas `inscricao.*`, sem login, com o coral pelo `slug`. No domínio `INSCRICAO_DOMINIO` só elas respondem.
  As telas recebem as URLs do servidor, nunca do Wayfinder, e nenhuma mostra dados de inscritos. Detalhes em "Inscrições e teste de voz" do modelo de dados.
- Naipe "A definir" (`naipes.provisorio`): onde a lista é de naipes de verdade, usar `Naipe::definitivos()`.
- Permissão nova entra no catálogo `App\Support\Acesso\Permissoes` e nos perfis padrão (`PerfisPadrao`).
- Nome do coral nas telas, e-mails e impressões: `CoralAtual::coral()->nome`, não `config('app.name')`.
- Testes: a `TestCase` cria o "Coral de Teste" com os perfis padrão (sem naipes nem ocasiões); `User::factory()` cria o vínculo
  (atributo `perfil` ou `comPerfil('Pastor')`); `noOutroCoral(fn …)` cria dados em outro coral.

## Versão
- Fonte única: arquivo `VERSION` na raiz (semver), lido em `config('app.version')` e mostrado no rodapé (`components/rodape.tsx`).
- Histórico em `CHANGELOG.md`. Quem decide o número e atualiza os dois é o agente `versionador` (`.claude/agents/versionador.md`):
  usar ao fechar uma entrega ou correção que vai para produção.
- Logo depois dele, o agente `documentador` (`.claude/agents/documentador.md`) atualiza o README e `docs/` (guias de uso e referência técnica).
- Tela criada ou alterada: antes do commit, o agente `web-designer` (`.claude/agents/web-designer.md`) revisa visual e usabilidade.
  Ele também cuida da identidade visual (logo, favicon, `docs/identidade-visual.md`, `design/`) e propõe antes de mudar.
- Os três agentes não fazem commit: a sessão principal faz quando o usuário autorizar.

## Contexto do coral
- 20 a 100 coralistas, 4 naipes (S, C, T, B) com subdivisões (S1/S2 etc.)
- Uma instalação atende vários corais, cada um isolado dos outros. Uma conta pode estar em vários corais, com um perfil em cada
- **Só regente, secretária, diretoria (e quem o coral cadastrar, como o pastor) fazem login.** Coralistas não acessam o sistema na V1; recebem tudo pelo WhatsApp
- Não há mensalidade hoje, mas pode haver no futuro: o modelo de dados deve permitir adicionar cobrança depois

## Escopo da V1
1. Login e perfis de acesso configuráveis por coral (padrão: administrador, regente, diretor, secretária, chefe de naipe, pastor)
2. Coralistas: cadastro, naipe/subnaipe com histórico de troca, situação (ativo/afastado/desligado), importação CSV, aniversariantes
3. Ensaios: agenda cadastrada manualmente (sem recorrência automática), chamada por naipe (presente, falta, falta justificada, atraso), ausência avisada lançada pela diretoria, % de presença por coralista e naipe
4. Repertório: obras (título, compositor, arranjador, formação, idioma), partitura PDF, kits de ensaio em áudio por naipe, status (em estudo/pronta/arquivada), ocasião ou tempo litúrgico, busca
5. Eventos e celebrações: cultos/missas e apresentações cadastrados manualmente, setlist ligado ao repertório, escala de quem canta, confirmação lançada pela diretoria, **mapa de posições no palco**
6. Avisos: cadastro de avisos (todos ou por naipe) com histórico, e-mail
7. **WhatsApp por "mensagem pronta"**: o sistema monta o texto (aviso, escala, link do kit) e abre o WhatsApp (link wa.me / compartilhamento) para a diretoria enviar ao grupo. Sem API oficial na V1
8. Painel do regente, exportação CSV/PDF, LGPD (consentimento, exclusão de dados)
9. Inscrição de interessados por página pública (análise e aprovação, QR Code, novos no grupo do WhatsApp) e teste de voz, feito uma vez por pessoa

## Fora da V1 (não implementar ainda)
Financeiro, acesso dos coralistas, API oficial do WhatsApp, push, Pix, logística de viagem, ingressos.

## Modelo de dados
[docs/modelo-de-dados.md](docs/modelo-de-dados.md): tabelas da V1, convenções (nomes em português, enums PHP em vez de enum do PostgreSQL) e quais tabelas cada entrega cria.

## Documento completo de funcionalidades
https://claude.ai/artifact/H8qPJuB6R5qMMTyYJjdcsm
