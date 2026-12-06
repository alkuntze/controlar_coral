# Modelo de dados da V1

Este documento lista as 20 tabelas da V1 do Gestão de Coral, para PostgreSQL.
Cada entrega cria as migrations das suas tabelas a partir dele (ver [Tabelas por entrega](#tabelas-por-entrega)).

Fontes: [CLAUDE.md](../CLAUDE.md) e o [documento de funcionalidades](https://claude.ai/artifact/H8qPJuB6R5qMMTyYJjdcsm).

## Decisões

- **Coralista não é usuário.** Só regente e diretoria fazem login (`users`). Os coralistas ficam em `coralistas`, sem senha.
  Quando houver acesso dos coralistas, entra uma FK opcional `coralistas.user_id`.
- **A cobrança futura entra sem mexer na V1.** Ela vira tabelas novas com FK para `coralistas`
  (por exemplo, `planos_cobranca` e `cobrancas (coralista_id, competencia, valor, vencimento, pago_em)`).
- **Valor atual + histórico.** O naipe e a situação atuais ficam em `coralistas`, para facilitar as consultas.
  Cada troca também grava uma linha em `coralista_naipes` ou `coralista_situacoes`, na mesma transação.
- **Sem recorrência automática** (decidido em 2026-12-02). Ensaios, cultos, missas e apresentações são cadastrados
  um a um pelo administrador ou pelo regente. Não há tabela de recorrência nem geração de datas.
- **Exclusão pela LGPD = anonimização.** Os dados pessoais são apagados e o registro continua, para não distorcer
  o % de presença nem as escalas antigas.
- **Links públicos por token.** Os coralistas não fazem login, então partitura e kit de áudio têm um link permanente
  `/k/{token}` para mandar no WhatsApp. Trocar o token invalida o link.
- **O painel do regente não mostra inadimplência na V1**, porque o financeiro está fora da V1.

## Convenções

- Tabelas e colunas em português, snake_case. As tabelas ficam no plural (`coralistas`) e os models no singular (`Coralista`).
  Como o plural em português não segue a regra do Laravel, cada model declara `protected $table`.
- Status e situações: coluna `string` + PHP backed enum em `app/Enums`, com cast no model.
  Não usar enum nativo do PostgreSQL (alterar os valores exige migration manual).
- `id` bigint, FKs com `constrained()`, `timestamps()` em todas as tabelas.
- `user_id` nas tabelas de histórico e lançamento = quem registrou (auditoria mínima; o log completo fica para depois).
- Datas em `date`, horários em `time`. O fuso da aplicação é `America/Sao_Paulo`.
- Arquivos no disco `local` (privado), servidos por controller.

## Diagrama

```mermaid
erDiagram
    users |o--o| coralistas : "também canta"
    coralistas |o--o| naipes : "lidera"
    naipes ||--o{ subnaipes : tem
    naipes ||--o{ coralistas : "naipe atual"
    subnaipes |o--o{ coralistas : "subnaipe atual"
    coralistas ||--o{ coralista_naipes : historico
    coralistas ||--o{ coralista_situacoes : historico
    coralistas ||--o{ presencas : ""
    coralistas ||--o{ ausencias_avisadas : ""
    coralistas ||--o{ evento_escalas : ""
    coralistas ||--o{ evento_posicoes : ""

    ensaios ||--o{ presencas : chamada

    obras ||--o{ obra_arquivos : ""
    obras }o--o{ ocasioes : obra_ocasiao
    naipes |o--o{ obra_arquivos : "kit do naipe"
    obras ||--o{ obra_solistas : solistas
    coralistas ||--o{ obra_solistas : "sola em"

    eventos ||--o{ evento_obras : setlist
    obras ||--o{ evento_obras : ""
    eventos ||--o{ evento_escalas : escala
    eventos ||--o{ evento_posicoes : "mapa de palco"
    ocasioes |o--o{ eventos : ""

    avisos }o--o{ naipes : aviso_naipe
    avisos ||--o{ envios : ""
```

## Tabelas

### Acesso

**`users`** (já existe, vem do starter kit). Colunas novas:

| Coluna | Tipo | Observação |
|---|---|---|
| `perfil` | string | enum `Perfil`: `admin`, `regente`, `secretaria`, `chefe_naipe` |
| `ativo` | boolean, default true | Usuário inativo não faz login |
| `coralista_id` | FK null, único → `coralistas` | O usuário também canta no coral. Obrigatório para o chefe de naipe |
| `master` | boolean, default false | Administrador master. Só um usuário pode ter `true` (índice único parcial `WHERE master`) |

O cadastro público (`/register`) do starter kit deve ser desligado: quem cria usuários é o administrador.

Já implementado: `perfil` e `ativo` (migration `2026_12_02_000001`), o enum `App\Enums\Perfil` e o acesso total do
administrador (`Gate::before` em `AppServiceProvider`). O administrador master é criado por `AdminSeeder`
(`php artisan db:seed`) com `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` do `.env`. Sem senha definida, o seeder
gera uma e a mostra uma única vez. Rodar de novo não troca a senha.

**Proteção do master** (decidido em 2026-12-02): ninguém pode rebaixar, desativar ou excluir o administrador master,
nem outro administrador nem ele mesmo (para o sistema nunca ficar sem acesso). Ele pode alterar nome, e-mail e senha.
A regra fica no model `User` (vale para qualquer caminho do código). Não existe exclusão da própria conta em Configurações: quem exclui usuários é o administrador. O `AdminSeeder` marca `master = true`.

### Coralistas e naipes

**`naipes`**: seed com Soprano, Contralto, Tenor e Baixo.

| Coluna | Tipo | Observação |
|---|---|---|
| `nome` | string | Soprano |
| `sigla` | string(3), único | S |
| `ordem` | smallint | Ordem de exibição |
| `lider_coralista_id` | FK null, único → `coralistas` | Líder do naipe (um por naipe), sempre um coralista do próprio naipe e não desligado |

**Liderança de naipe** (decidido em 2026-12-03): liderar é um fato do coral, ligado ao coralista, e não depende de login.
- O regente define o líder na tela Naipes. Mudar de naipe ou ser desligado tira a liderança.
- O acesso ao sistema é opcional: o administrador dá pela ficha do coralista líder ("Dar acesso ao sistema"),
  e o usuário nasce com perfil `chefe_naipe` ligado ao coralista. A tela Usuários não cria chefe de naipe.
- O naipe que o chefe enxerga é sempre o que o coralista dele lidera (`User::naipeLideradoId()`).
  Não há `users.naipe_id` (removido em `2026_12_03_000001`): assim o naipe do usuário e o do coralista nunca divergem.
- Chefe cujo coralista deixou de liderar continua com login, mas não vê dados até voltar a liderar.

**`subnaipes`**

| Coluna | Tipo | Observação |
|---|---|---|
| `naipe_id` | FK → `naipes` | |
| `nome` | string | S1, S2. Único por naipe |
| `ordem` | smallint | |

**`coralistas`**

| Coluna | Tipo | Observação |
|---|---|---|
| `nome` | string | |
| `email` | string null | Recebe os avisos por e-mail |
| `telefone` | string null | WhatsApp, só dígitos com DDI (5551999998888) |
| `data_nascimento` | date null | Aniversariantes |
| `foto_path` | string null | |
| `data_entrada` | date | |
| `naipe_id` | FK → `naipes` | Naipe atual |
| `subnaipe_id` | FK null → `subnaipes` | Subnaipe atual; deve pertencer ao `naipe_id` |
| `situacao` | string | enum `SituacaoCoralista`: `ativo`, `afastado`, `desligado` |
| `solista` | boolean | Pode ser escolhido como solista nas obras |
| `observacoes` | text null | |
| `consentimento_em` | timestamp null | LGPD: quando o consentimento foi registrado |
| `consentimento_versao` | string null | Versão do termo aceito |
| `anonimizado_em` | timestamp null | Preenchido na exclusão LGPD |

Índices: `situacao`, `naipe_id`, e um índice de expressão em `(extract(month from data_nascimento), extract(day from data_nascimento))` para os aniversariantes.

**`coralista_naipes`**: histórico de troca de naipe. O registro aberto (`fim` null) é o atual.

| Coluna | Tipo |
|---|---|
| `coralista_id` | FK → `coralistas` |
| `naipe_id` | FK → `naipes` |
| `subnaipe_id` | FK null → `subnaipes` |
| `inicio` | date |
| `fim` | date null |
| `user_id` | FK null → `users` |

**`coralista_situacoes`**: histórico de situação.

| Coluna | Tipo |
|---|---|
| `coralista_id` | FK → `coralistas` |
| `situacao` | string (enum `SituacaoCoralista`) |
| `inicio` | date |
| `motivo` | string null |
| `user_id` | FK null → `users` |

### Agenda: ensaios e presença

**`ensaios`**

| Coluna | Tipo | Observação |
|---|---|---|
| `data` | date | |
| `hora_inicio` | time | |
| `hora_fim` | time null | |
| `local` | string null | |
| `observacoes` | text null | |
| `cancelado` | boolean, default false | Ensaio cancelado não entra no % de presença |

**`presencas`**: chamada. Única por (`ensaio_id`, `coralista_id`).

| Coluna | Tipo | Observação |
|---|---|---|
| `ensaio_id` | FK → `ensaios` | |
| `coralista_id` | FK → `coralistas` | |
| `naipe_id` | FK → `naipes` | Naipe do coralista no dia da chamada: o % por naipe não muda se ele trocar de naipe depois |
| `status` | string | enum `StatusPresenca`: `presente`, `falta`, `falta_justificada`, `atraso` |
| `observacao` | string null | |
| `user_id` | FK null → `users` | Quem fez a chamada |

O % de presença é calculado na consulta, sem coluna armazenada: (presente + atraso) / ensaios não cancelados com chamada.
O atraso conta como presença no % (decidido em 2026-12-02), mas continua registrado como `atraso`:
o painel do regente mostra quem está chegando atrasado (ver [Sem tabela própria](#sem-tabela-própria)).

**`ausencias_avisadas`**: lançadas pela diretoria antes do ensaio.

| Coluna | Tipo | Observação |
|---|---|---|
| `coralista_id` | FK → `coralistas` | |
| `data_inicio` | date | |
| `data_fim` | date | Igual a `data_inicio` quando for um dia só |
| `motivo` | string null | |
| `user_id` | FK null → `users` | |

Ao abrir a chamada, quem tem ausência cobrindo a data já vem marcado como `falta_justificada`.
Se a ausência for lançada depois da chamada, as `falta` já registradas no período passam a `falta_justificada`.

Regras da chamada:
- só a partir do dia do ensaio e nunca em ensaio cancelado;
- a lista traz os coralistas ativos, mais quem já tem registro naquele ensaio;
- ensaio com chamada não pode ser excluído, só cancelado (senão a frequência muda sem rastro).

### Repertório

**`obras`**

| Coluna | Tipo | Observação |
|---|---|---|
| `titulo` | string | |
| `compositor` | string null | |
| `arranjador` | string null | |
| `formacao` | string null | SATB, SSA, uníssono |
| `idioma` | string null | |
| `status` | string | enum `StatusObra`: `em_estudo`, `pronta`, `arquivada` |
| `observacoes` | text null | |

| `busca` | text | Título, compositor e arranjador em minúsculas e sem acento (preenchida pelo model) |

Busca (decidido em 2026-12-04): a coluna `busca` é normalizada em PHP (`Obra::normalizar`), e o termo também,
então "gloria" acha "Glória" e funciona igual no PostgreSQL e no SQLite dos testes.
No PostgreSQL há a extensão `pg_trgm` e o índice GIN `obras_busca_trgm` em `busca`, para o `LIKE '%termo%'`.
Sem filtro de situação, a lista mostra só as obras em uso (em estudo e prontas).

**`ocasioes`**: seed com Advento, Natal, Quaresma, Semana Santa, Páscoa, Pentecostes, Tempo Comum, Casamento e Exéquias.

| Coluna | Tipo |
|---|---|
| `nome` | string, único |
| `ordem` | smallint |

**`obra_ocasiao`**: pivot (`obra_id`, `ocasiao_id`), chave primária composta.

**`obra_arquivos`**

| Coluna | Tipo | Observação |
|---|---|---|
| `obra_id` | FK → `obras` | |
| `tipo` | string | enum `TipoArquivo`: `partitura`, `kit_audio` |
| `naipe_id` | FK null → `naipes` | Kit de um naipe. Null = todos (partitura geral, áudio tutti) |
| `subnaipe_id` | FK null → `subnaipes` | Kit específico de S1, S2 |
| `titulo` | string | |
| `path` | string | Caminho no disco `local` |
| `mime` | string | |
| `tamanho` | integer | Bytes |
| `token_publico` | string(32), único | Link `/k/{token}` |

**Arquivos e links** (Entrega 3, 2026-12-04):
- Disco `local` (privado), em `obras/{obra_id}/`. Até 20 MB por arquivo (`public/.user.ini` sobe o limite do PHP; o nginx já aceita 20M).
- Partitura: PDF, JPG ou PNG. Kit: MP3, M4A, OGG/OPUS (áudio do WhatsApp), WAV.
- `/k/{token}` é uma página pública (sem login, `noindex`) com player de áudio ou botão para abrir a partitura, e "Baixar".
  "Gerar link novo" troca o token e invalida o link antigo. Limite de 300 acessos por minuto por IP.
- Apagar o arquivo ou a obra apaga também do disco. Para tirar do repertório sem apagar, usar a situação `arquivada`.
- "Enviar no WhatsApp" na obra abre a tela de envio já com a mensagem e os links de todos os arquivos.

**`obra_solistas`**: quem sola em cada obra (2026-12-08).

| Coluna | Tipo | Observação |
|---|---|---|
| `obra_id` | FK → `obras`, cascade | |
| `coralista_id` | FK → `coralistas`, cascade | Único por obra |
| `observacao` | string(120) null | Trecho ou papel: "estrofe 2", "1º solo" |
| `ordem` | smallint | Ordem na obra |

- Só entra quem tem `coralistas.solista`. Quem deixa de ser solista continua nas obras em que já estava, marcado como "não é mais solista".
- A edição é na página da obra (lista salva a cada mudança, como o setlist), por quem pode editar o repertório. O log guarda um resumo `Solistas`.
- O setlist do evento, a mensagem do WhatsApp e a folha impressa mostram os solistas de cada obra. Não há escolha de solista por evento.
- A exclusão de dados (LGPD) tira o coralista das obras e desmarca `solista`.

### Eventos e celebrações

**`eventos`**

| Coluna | Tipo | Observação |
|---|---|---|
| `tipo` | string | enum `TipoEvento`: `celebracao`, `apresentacao` |
| `titulo` | string | |
| `data` | date | |
| `hora_inicio` | time | |
| `horario_chegada` | time null | |
| `local` | string null | |
| `traje` | string null | |
| `ocasiao_id` | FK null → `ocasioes` | Tempo litúrgico ou ocasião |
| `observacoes` | text null | |
| `palco_fileiras` | smallint null | Tamanho da grade do mapa de palco |
| `palco_colunas` | smallint null | |

**`evento_obras`**: setlist.

| Coluna | Tipo | Observação |
|---|---|---|
| `evento_id` | FK → `eventos` | |
| `obra_id` | FK → `obras` | |
| `ordem` | smallint | Única por evento |
| `observacao` | string null | "Só 1ª e 3ª estrofes" |

**`evento_escalas`**: quem canta e a confirmação. Única por (`evento_id`, `coralista_id`).

| Coluna | Tipo | Observação |
|---|---|---|
| `evento_id` | FK → `eventos` | |
| `coralista_id` | FK → `coralistas` | |
| `confirmacao` | string | enum `Confirmacao`: `pendente`, `confirmado`, `recusado` |
| `confirmado_em` | timestamp null | |
| `user_id` | FK null → `users` | Quem lançou a confirmação |

**`evento_posicoes`**: mapa de palco.

| Coluna | Tipo | Observação |
|---|---|---|
| `evento_id` | FK → `eventos` | |
| `coralista_id` | FK → `coralistas` | Deve estar na escala do evento |
| `fileira` | smallint | 1 = frente |
| `coluna` | smallint | 1 = esquerda de quem olha o palco |

Únicos: (`evento_id`, `fileira`, `coluna`) e (`evento_id`, `coralista_id`).
"Copiar o mapa de outro evento" é uma ação da tela, sem tabela própria.

**Regras dos eventos** (Entrega 4, 2026-12-05, migration `2026_12_05_000001`):
- Setlist: a tela manda a lista inteira a cada mudança (a ordem é refeita de 1 a N). A mesma obra pode aparecer
  duas vezes; obras arquivadas não aparecem para incluir. Obra que está em algum setlist não pode ser excluída (FK `restrict`).
- Escala: só entram coralistas ativos, como `pendente`. Quem sai da escala perde a confirmação e o lugar no palco.
  A tela marca quem tem ausência avisada cobrindo a data, e "Marcar todos" do naipe deixa essas pessoas de fora.
- Confirmação: lançada pela diretoria a cada toque, sem botão de salvar. `recusado` ("Não vai") tira a pessoa do palco.
- Palco: até 10 fileiras e 30 colunas. Só entra quem está na escala e não recusou.
  Monta-se arrastando e soltando (mouse; no celular, tocar e segurar) ou tocando no nome e depois no lugar.
  Soltar sobre alguém troca os dois. O arraste usa Pointer Events (`hooks/use-arrastar.ts`), sem biblioteca.
  "Distribuir por naipe" preenche coluna a coluna, na ordem dos naipes (soprano à esquerda de quem olha).
  "Copiar de outro evento" traz o tamanho da grade e só as pessoas que também cantam neste evento.
- Excluir o evento apaga setlist, escala e palco (cascade).

### Comunicação

**`avisos`**: a própria tabela é o histórico.

| Coluna | Tipo | Observação |
|---|---|---|
| `titulo` | string | |
| `corpo` | text | |
| `para_todos` | boolean | False = só os naipes de `aviso_naipe` |
| `user_id` | FK → `users` | Autor |
| `email_enviado_em` | timestamp null | |

**`aviso_naipe`**: pivot (`aviso_id`, `naipe_id`), chave primária composta.

**Regras dos avisos** (Entrega 4):
- E-mail: um por coralista (ninguém vê o endereço dos outros), só para quem está **ativo, tem e-mail e consentimento (LGPD)**
  e é do público do aviso. Roda depois da resposta (`dispatchAfterResponse`), sem depender de worker de fila.
  Cada envio grava `email_enviado_em` e uma linha em `envios` (canal `email`). Dá para reenviar.
- WhatsApp: a mensagem pronta vai para a tela WhatsApp com `ref=aviso:{id}` (ou `evento:{id}`), e o envio fica ligado ao aviso ou evento.
- Excluir o aviso mantém as linhas de `envios`, sem o vínculo.

**`grupos_whatsapp`**: grupos do coral no WhatsApp (geral, líderes, por naipe...). Criada em `2026_12_03_100000`.

| Coluna | Tipo | Observação |
|---|---|---|
| `nome` | string, único | Ex.: Coral – Geral |
| `descricao` | string null | Para quem é o grupo |
| `link_convite` | string | `https://chat.whatsapp.com/...`: abre a conversa do grupo para quem já participa |
| `ativo` | boolean, default true | Inativo não aparece na hora de enviar |

Grupo que já recebeu mensagens não é excluído, só desativado (mantém o histórico).

**`envios`**: registro do que foi mandado por e-mail ou compartilhado no WhatsApp. Criada em `2026_12_03_100000`.

| Coluna | Tipo | Observação |
|---|---|---|
| `canal` | string | enum `Canal`: `email`, `whatsapp` |
| `enviavel_type` / `enviavel_id` | morph null | `aviso`, `evento` (escala, setlist) ou `obra_arquivo` (kit). Null em mensagem avulsa |
| `grupo_whatsapp_id` | FK null → `grupos_whatsapp` | Grupo escolhido no envio pelo WhatsApp |
| `coralista_id` | FK null → `coralistas` | Conversa individual (wa.me). Criada em `2026_12_06_000001` |
| `texto` | text | Mensagem montada |
| `user_id` | FK → `users` | |

**Envio pelo WhatsApp** (decidido em 2026-12-03): sem API oficial, nenhum link abre um grupo com o texto já escrito.
O botão "Copiar e abrir o grupo" copia a mensagem e abre o link de convite do grupo; a pessoa cola e envia.
O registro é feito nesse clique: não há como saber se a mensagem foi de fato enviada.
A tela WhatsApp já permite mensagem avulsa; avisos, escalas e kits vão reaproveitar o mesmo fluxo.
Usar `Relation::enforceMorphMap` com os aliases acima (mais `ensaio`, para o lembrete), em vez do nome da classe.

**Mensagem individual** (Entrega 5, 2026-12-06): link `wa.me/{telefone}?text=...` abre a conversa com o texto pronto.
Só para quem tem telefone **e consentimento** (mesma regra do e-mail) e para quem pode ver o coralista (o líder, só o próprio naipe).
Usos: "Perguntar" a confirmação dos pendentes na escala, "Parabenizar" nos aniversariantes, botão WhatsApp na ficha do coralista.
O lembrete de ensaio (ou aviso de cancelamento) vai para o grupo, pelo fluxo normal.

### Log do sistema

**`atividades`**: o que foi feito, por quem, quando e de onde. Criada em `2026_12_07_000001`. Só recebe inserções.

| Coluna | Tipo | Observação |
|---|---|---|
| `user_id` | FK null → `users` | Quem fez. Null em comando de terminal, seed e tentativa de login (`nullOnDelete`) |
| `usuario_nome` | string null | Nome de quem fez, guardado na hora |
| `acao` | string | enum `AcaoAtividade`: `criou`, `alterou`, `excluiu`, `entrou`, `saiu`, `login_falhou`, `login_bloqueado`, `senha_redefinida`, `visualizou`, `exportou`, `importou`, `enviou_whatsapp`, `enviou_email` |
| `alvo_tipo` / `alvo_id` | alias do morph map + id, null | Registro afetado (não é FK: o registro pode ter sido excluído) |
| `alvo_descricao` | string null | Como o registro se chamava na hora (ex.: "Maria Silva", "Missa de Natal (24/12/2026)") |
| `antes` / `depois` | jsonb null | Só os campos que mudaram. Na inclusão, só `depois`; na exclusão, só `antes` |
| `detalhes` | jsonb null | Contexto (`contexto`: "Chamada", "Escala", "Setlist", "Mapa do palco"…) e dados da ação (formato da exportação, texto do WhatsApp, e-mail digitado no login…) |
| `ip`, `user_agent`, `metodo`, `url` | | De onde veio. No terminal, `metodo` = `CLI` e `url` = o comando |
| `created_at` | timestamp | Sem `updated_at` |

Decisões (2026-12-03):
- **Guardado para sempre** e **intacto**: a anonimização LGPD de um coralista não apaga os valores antigos do log.
- Senhas, tokens e segredos de dois fatores aparecem só como `••••••` (registra que mudou, não o valor).
- Só o administrador vê (`Gate verLog`). Tela em **Log do sistema**, com filtros, exportação CSV e o botão **Histórico** nas páginas dos registros.

Como registrar:
- Models com o trait `Auditavel` (`app/Models/Concerns`) registram sozinhos inclusão, alteração e exclusão.
  Hoje: `User`, `Coralista`, `Naipe`, `Subnaipe`, `Ensaio`, `AusenciaAvisada`, `Obra`, `ObraArquivo`, `Evento`, `EventoEscala`, `Aviso`, `GrupoWhatsapp`.
  Todo model com trait precisa de alias no morph map e pode sobrescrever `descricaoAuditoria()`.
- Operações em massa (query builder, `sync`, apagar e recriar listas) não disparam eventos: o controller usa
  `Auditoria::semRegistro()` e registra um resumo com `Auditoria::complementar()` (junta na alteração do mesmo registro na mesma requisição)
  ou `Auditoria::registrar()`. Exemplos: chamada (só quem mudou), escala, setlist, mapa do palco, ocasiões da obra, naipes do aviso.
- Login, saída, falhas e bloqueio: listener `App\Listeners\RegistrarAcesso`.
- Nomes legíveis de tipos, campos, enums e chaves estrangeiras: `App\Support\Auditoria\Catalogo`. Campo novo em tabela auditada → acrescentar lá.

### Sem tabela própria

- **Painel do regente:** próximos ensaios e eventos, presença recente, confirmações pendentes e **atrasos**:
  quem teve `atraso` nos **últimos 3 ensaios** realizados (não cancelados), com a quantidade, do maior para o menor. São consultas.
- **Aniversariantes:** consulta.
- **Exportação** (Entrega 5): CSV com `;` e BOM (abre direto no Excel em português; texto que começa com `=`, `+`, `-` ou `@` é neutralizado)
  e página de impressão (`resources/views/impressao`) que o navegador salva em PDF, sem biblioteca de PDF no servidor.
  Lista de coralistas (com os filtros da tela), frequência (período e naipe) e folha do evento (dados, setlist, escala e mapa do palco).
  O líder de naipe exporta só o próprio naipe; a folha do evento não leva telefone nem e-mail.
- **LGPD, direito de acesso:** "Baixar dados" na ficha do coralista gera um JSON com dados pessoais, consentimento, históricos,
  presenças, ausências, escalas e mensagens individuais. Só regente, secretária e administrador.
- **Backup:** rotina de infraestrutura (`pg_dump` agendado), fora do banco.

## Permissões por perfil

| Ação | Administrador | Regente | Secretária | Chefe de naipe |
|---|---|---|---|---|
| Usuários (criar, editar, excluir) | Sim | Não | Não | Não |
| Ver coralistas e aniversariantes | Todos | Todos | Todos | Só do próprio naipe |
| Cadastrar, editar, importar CSV, mudar situação, excluir dados (LGPD) | Sim | Sim | Sim | Não |
| Subnaipes e líder do naipe | Sim | Sim | Só ver | Só ver |
| Dar acesso ao sistema a um líder de naipe | Sim | Não | Não | Não |
| Repertório (obras, partituras, kits) | Sim | Sim | Sim | Só ver e copiar links |
| Eventos: cadastro, setlist, escala e mapa do palco | Sim | Sim | Sim | Só ver |
| Confirmação da escala | Todos | Todos | Todos | Só do próprio naipe |
| Avisos: ver | Todos | Todos | Todos | Os para todos e os do próprio naipe |
| Avisos: criar, editar, excluir, enviar por e-mail | Sim | Sim | Sim | Só para o próprio naipe e só os que escreveu |
| Grupos do WhatsApp e envio de mensagens | Sim | Sim | Sim | Não |
| Mensagem individual no WhatsApp | Todos | Todos | Todos | Só do próprio naipe |
| Exportar CSV/PDF (coralistas, frequência, evento) | Todos | Todos | Todos | Só do próprio naipe |
| Baixar dados do coralista (LGPD) | Sim | Sim | Sim | Não |
| Ensaios (cadastrar, editar, cancelar, excluir) | Sim | Sim | Sim | Só ver |
| Chamada e ausências avisadas | Todos | Todos | Todos | Só do próprio naipe |
| Frequência e painel | Todos | Todos | Todos | Só do próprio naipe |
| Log do sistema | Sim | Não | Não | Não |

**Secretária** (decidido em 2026-12-03): cuida do dia a dia do coral com as mesmas permissões do regente sobre
coralistas, agenda, chamada e ausências (`User::gerenciaCoral()`). Não mexe na estrutura dos naipes nem em usuários.
É cadastrada pelo administrador em Usuários e pode estar ligada a um coralista, se também cantar.

O administrador passa em qualquer permissão (`Gate::before`). As regras ficam em `app/Policies`.
O master tem a proteção extra descrita em [Acesso](#acesso).

## Tabelas por entrega

| Entrega | Tabelas |
|---|---|
| 1. Base | `users` (`naipe_id`, `coralista_id`, `master`), `naipes`, `subnaipes`, `coralistas`, `coralista_naipes`, `coralista_situacoes` |
| 2. Ensaios | `ensaios`, `presencas`, `ausencias_avisadas` |
| 3. Repertório | `obras`, `ocasioes`, `obra_ocasiao`, `obra_arquivos` |
| 4. Eventos e avisos | `eventos`, `evento_obras`, `evento_escalas`, `evento_posicoes`, `avisos`, `aviso_naipe` (criadas) |
| 5. WhatsApp | `grupos_whatsapp`, `envios` (já criadas: cadastro de grupos e mensagem avulsa) |
| Log do sistema | `atividades` |
| Solistas | `obra_solistas`, `coralistas.solista` |

A exportação CSV/PDF e a LGPD não criam tabelas novas: as colunas de consentimento já entram na Entrega 1.

## Em aberto

- Painel de atrasos: a partir de quantos atrasos (nos últimos 3 ensaios) destacar alguém?
  Premissa: lista quem teve pelo menos 1 e destaca quem atrasou em 2 ou mais.
