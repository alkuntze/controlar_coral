# Modelo de dados da V1

Este documento lista as 21 tabelas da V1 do Gestão de Coral, para PostgreSQL.
Cada entrega cria as migrations das suas tabelas a partir dele (ver [Tabelas por entrega](#tabelas-por-entrega)).

Fontes: [CLAUDE.md](../CLAUDE.md) e o [documento de funcionalidades](https://claude.ai/artifact/H8qPJuB6R5qMMTyYJjdcsm).

## Decisões

- **Coralista não é usuário.** Só regente e diretoria fazem login (`users`). Os coralistas ficam em `coralistas`, sem senha.
  Quando houver acesso dos coralistas, entra uma FK opcional `coralistas.user_id`.
- **A cobrança futura entra sem mexer na V1.** Ela vira tabelas novas com FK para `coralistas`
  (por exemplo, `planos_cobranca` e `cobrancas (coralista_id, competencia, valor, vencimento, pago_em)`).
- **Valor atual + histórico.** O naipe e a situação atuais ficam em `coralistas`, para facilitar as consultas.
  Cada troca também grava uma linha em `coralista_naipes` ou `coralista_situacoes`, na mesma transação.
- **Agenda materializada.** Uma `recorrencia` gera as linhas de `ensaios` ou `eventos` à frente (por exemplo, 12 semanas),
  por comando agendado. A chamada, a escala e o setlist sempre se ligam a uma ocorrência concreta.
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
    users }o--o| naipes : "chefe de"
    naipes ||--o{ subnaipes : tem
    naipes ||--o{ coralistas : "naipe atual"
    subnaipes |o--o{ coralistas : "subnaipe atual"
    coralistas ||--o{ coralista_naipes : historico
    coralistas ||--o{ coralista_situacoes : historico
    coralistas ||--o{ presencas : ""
    coralistas ||--o{ ausencias_avisadas : ""
    coralistas ||--o{ evento_escalas : ""
    coralistas ||--o{ evento_posicoes : ""

    recorrencias |o--o{ ensaios : gera
    recorrencias |o--o{ eventos : gera
    ensaios ||--o{ presencas : chamada

    obras ||--o{ obra_arquivos : ""
    obras }o--o{ ocasioes : obra_ocasiao
    naipes |o--o{ obra_arquivos : "kit do naipe"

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
| `perfil` | string | enum `Perfil`: `admin`, `regente`, `chefe_naipe` |
| `naipe_id` | FK null → `naipes` | Obrigatório quando `perfil = chefe_naipe`: limita a chamada e os avisos ao naipe |
| `ativo` | boolean, default true | Usuário inativo não faz login |

O cadastro público (`/register`) do starter kit deve ser desligado: quem cria usuários é o administrador.

Já implementado: `perfil` e `ativo` (migration `2026_12_02_000001`), o enum `App\Enums\Perfil` e o acesso total do
administrador (`Gate::before` em `AppServiceProvider`). O administrador master é criado por `AdminSeeder`
(`php artisan db:seed`) com `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` do `.env`. Sem senha definida, o seeder
gera uma e a mostra uma única vez. Rodar de novo não troca a senha. Falta a coluna `naipe_id`, que depende de `naipes`.

### Coralistas e naipes

**`naipes`**: seed com Soprano, Contralto, Tenor e Baixo.

| Coluna | Tipo | Observação |
|---|---|---|
| `nome` | string | Soprano |
| `sigla` | string(3), único | S |
| `ordem` | smallint | Ordem de exibição |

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

**`recorrencias`**: regra que gera ensaios ou celebrações semanais.

| Coluna | Tipo | Observação |
|---|---|---|
| `tipo` | string | enum `TipoRecorrencia`: `ensaio`, `celebracao` |
| `titulo` | string | "Ensaio geral", "Missa das 10h" |
| `dia_semana` | smallint | 0 = domingo … 6 = sábado |
| `hora_inicio` | time | |
| `hora_fim` | time null | |
| `local` | string null | |
| `vigencia_inicio` | date | |
| `vigencia_fim` | date null | Null = sem fim |

Mudar uma recorrência altera só as ocorrências futuras que ainda não têm chamada ou escala.

**`ensaios`**

| Coluna | Tipo | Observação |
|---|---|---|
| `recorrencia_id` | FK null → `recorrencias` | Null = ensaio avulso |
| `data` | date | Única por recorrência |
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
| `status` | string | enum `StatusPresenca`: `presente`, `falta`, `falta_justificada`, `atraso` |
| `observacao` | string null | |
| `user_id` | FK null → `users` | Quem fez a chamada |

O % de presença é calculado na consulta, sem coluna armazenada: (presente + atraso) / ensaios não cancelados com chamada.
A regra de contar o atraso como presença é uma premissa a confirmar com o regente.

**`ausencias_avisadas`**: lançadas pela diretoria antes do ensaio.

| Coluna | Tipo | Observação |
|---|---|---|
| `coralista_id` | FK → `coralistas` | |
| `data_inicio` | date | |
| `data_fim` | date | Igual a `data_inicio` quando for um dia só |
| `motivo` | string null | |
| `user_id` | FK null → `users` | |

Ao abrir a chamada, quem tem ausência cobrindo a data já vem marcado como `falta_justificada`.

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

Busca: extensão `pg_trgm` + índice GIN em `titulo`, `compositor` e `arranjador`, consultados com `ILIKE`.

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

### Eventos e celebrações

**`eventos`**

| Coluna | Tipo | Observação |
|---|---|---|
| `tipo` | string | enum `TipoEvento`: `celebracao`, `apresentacao` |
| `recorrencia_id` | FK null → `recorrencias` | Celebração gerada pela recorrência |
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

**`envios`**: registro do que foi mandado por e-mail ou compartilhado no WhatsApp.

| Coluna | Tipo | Observação |
|---|---|---|
| `canal` | string | enum `Canal`: `email`, `whatsapp` |
| `enviavel_type` / `enviavel_id` | morph | `aviso`, `evento` (escala, setlist) ou `obra_arquivo` (kit) |
| `texto` | text | Mensagem montada |
| `user_id` | FK → `users` | |

No WhatsApp, o registro é feito quando a diretoria clica em "abrir WhatsApp". Não há como saber se a mensagem foi de fato enviada.
Usar `Relation::enforceMorphMap` com os aliases acima, em vez do nome da classe.

### Sem tabela própria

- **Painel do regente:** próximos ensaios e eventos, presença recente, confirmações pendentes. São consultas.
- **Aniversariantes, exportação CSV/PDF:** consultas.
- **Backup:** rotina de infraestrutura (`pg_dump` agendado), fora do banco.

## Tabelas por entrega

| Entrega | Tabelas |
|---|---|
| 1. Base | `users` (colunas novas), `naipes`, `subnaipes`, `coralistas`, `coralista_naipes`, `coralista_situacoes` |
| 2. Ensaios | `recorrencias`, `ensaios`, `presencas`, `ausencias_avisadas` |
| 3. Repertório | `obras`, `ocasioes`, `obra_ocasiao`, `obra_arquivos` |
| 4. Eventos e avisos | `eventos`, `evento_obras`, `evento_escalas`, `evento_posicoes`, `avisos`, `aviso_naipe` |
| 5. WhatsApp | `envios` |

A exportação CSV/PDF e a LGPD não criam tabelas novas: as colunas de consentimento já entram na Entrega 1.

## Em aberto

- O atraso conta como presença no %? (premissa atual: sim)
- O chefe de naipe pode ser também um coralista? Se sim, falta a FK `users.coralista_id`.
- Quantas semanas à frente as recorrências devem gerar? (premissa: 12)
