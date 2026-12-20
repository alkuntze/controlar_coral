<?php

namespace App\Support\Auditoria;

use App\Enums\Confirmacao;
use App\Enums\Perfil;
use App\Enums\SituacaoCoralista;
use App\Enums\SituacaoInscricao;
use App\Enums\StatusObra;
use App\Enums\TipoArquivo;
use App\Enums\TipoEvento;
use App\Models\Coralista;
use App\Models\Evento;
use App\Models\Naipe;
use App\Models\Obra;
use App\Models\Ocasiao;
use App\Models\PerfilAcesso;
use App\Models\Subnaipe;
use App\Models\User;

/** Nomes legíveis do log: tipos de registro, campos, enums e chaves estrangeiras. */
class Catalogo
{
    /** Alias do morph map → nome na tela e rota da página do registro (com o id como parâmetro). */
    public const TIPOS = [
        'coralista' => ['Coralista', 'coralistas.show'],
        'user' => ['Usuário', 'usuarios.edit'],
        'naipe' => ['Naipe', null],
        'subnaipe' => ['Subnaipe', null],
        'ensaio' => ['Ensaio', 'ensaios.show'],
        'ausencia' => ['Ausência avisada', null],
        'obra' => ['Obra', 'obras.show'],
        'obra_arquivo' => ['Arquivo de obra', null],
        'evento' => ['Evento', 'eventos.show'],
        'evento_escala' => ['Confirmação de escala', null],
        'aviso' => ['Aviso', 'avisos.show'],
        'grupo_whatsapp' => ['Grupo do WhatsApp', 'whatsapp.grupos.edit'],
        'coral' => ['Coral', 'corais.edit'],
        'perfil' => ['Perfil de acesso', 'perfis.edit'],
        'coral_usuario' => ['Usuário do coral', null],
        'inscricao' => ['Inscrição', 'inscricoes.show'],
        'inscricao_periodo' => ['Período de inscrição', 'inscricoes.periodos.edit'],
        'inscricao_pagina' => ['Página de inscrição', null],
    ];

    public const CAMPOS = [
        'nome' => 'Nome',
        'name' => 'Nome',
        'email' => 'E-mail',
        'telefone' => 'Telefone',
        'data_nascimento' => 'Data de nascimento',
        'foto_path' => 'Foto',
        'solista' => 'Solista',
        'data_entrada' => 'Data de entrada',
        'naipe_id' => 'Naipe',
        'subnaipe_id' => 'Subnaipe',
        'situacao' => 'Situação',
        'observacoes' => 'Observações',
        'consentimento_em' => 'Consentimento LGPD em',
        'consentimento_versao' => 'Versão do termo LGPD',
        'anonimizado_em' => 'Anonimizado em',
        'perfil' => 'Perfil',
        'perfil_id' => 'Perfil',
        'permissoes' => 'Permissões',
        'so_proprio_naipe' => 'Só o próprio naipe',
        'administrador' => 'Administrador',
        'igreja' => 'Igreja',
        'cidade' => 'Cidade',
        'ativo' => 'Ativo',
        'coralista_id' => 'Coralista',
        'master' => 'Administrador master',
        'password' => 'Senha',
        'email_verified_at' => 'E-mail verificado em',
        'two_factor_secret' => 'Chave da autenticação em dois fatores',
        'two_factor_recovery_codes' => 'Códigos de recuperação',
        'two_factor_confirmed_at' => 'Dois fatores confirmados em',
        'sigla' => 'Sigla',
        'ordem' => 'Ordem',
        'lider_coralista_id' => 'Líder',
        'data' => 'Data',
        'hora_inicio' => 'Início',
        'hora_fim' => 'Término',
        'local' => 'Local',
        'cancelado' => 'Cancelado',
        'data_inicio' => 'Data inicial',
        'data_fim' => 'Data final',
        'motivo' => 'Motivo',
        'user_id' => 'Lançado por',
        'titulo' => 'Título',
        'compositor' => 'Compositor',
        'arranjador' => 'Arranjador',
        'formacao' => 'Formação',
        'idioma' => 'Idioma',
        'status' => 'Status',
        'obra_id' => 'Obra',
        'tipo' => 'Tipo',
        'tamanho' => 'Tamanho',
        'token_publico' => 'Link público',
        'horario_chegada' => 'Chegada do coral',
        'traje' => 'Traje',
        'ocasiao_id' => 'Ocasião',
        'palco_fileiras' => 'Fileiras do palco',
        'palco_colunas' => 'Colunas do palco',
        'evento_id' => 'Evento',
        'confirmacao' => 'Confirmação',
        'confirmado_em' => 'Confirmado em',
        'corpo' => 'Texto',
        'para_todos' => 'Para todos',
        'email_enviado_em' => 'E-mail enviado em',
        'descricao' => 'Para quem é',
        'link_convite' => 'Link do grupo',
        'slug' => 'Endereço da inscrição',
        'provisorio' => 'Provisório',
        'ano' => 'Ano',
        'abre_em' => 'Abre em',
        'encerra_em' => 'Encerra em',
        'mensagem' => 'Mensagem',
        'anotacoes' => 'Anotações',
        'analisado_por' => 'Analisada por',
        'analisado_em' => 'Analisada em',
        'no_grupo_em' => 'No grupo do WhatsApp desde',
        'no_grupo_por' => 'Marcado no grupo por',
        'logo_path' => 'Logo',
        'fundo_path' => 'Foto de fundo',
        'foco' => 'Foco da foto',
        'cor' => 'Cor',
        'chamada' => 'Chamada',
        'apoio' => 'Texto de apoio',
        'informacoes' => 'Informações dos ensaios',
    ];

    /** "tipo.campo" → enum com label(). */
    public const ENUMS = [
        'coralista.situacao' => SituacaoCoralista::class,
        'inscricao.situacao' => SituacaoInscricao::class,
        'user.perfil' => Perfil::class,
        'obra.status' => StatusObra::class,
        'obra_arquivo.tipo' => TipoArquivo::class,
        'evento.tipo' => TipoEvento::class,
        'evento_escala.confirmacao' => Confirmacao::class,
    ];

    /** Chave estrangeira → [model, coluna com o nome]. */
    public const REFERENCIAS = [
        'naipe_id' => [Naipe::class, 'nome'],
        'subnaipe_id' => [Subnaipe::class, 'nome'],
        'coralista_id' => [Coralista::class, 'nome'],
        'lider_coralista_id' => [Coralista::class, 'nome'],
        'ocasiao_id' => [Ocasiao::class, 'nome'],
        'obra_id' => [Obra::class, 'titulo'],
        'user_id' => [User::class, 'name'],
        'analisado_por' => [User::class, 'name'],
        'no_grupo_por' => [User::class, 'name'],
        'evento_id' => [Evento::class, 'titulo'],
        'perfil_id' => [PerfilAcesso::class, 'nome'],
    ];

    public static function tipo(?string $alias): ?string
    {
        return $alias === null ? null : (self::TIPOS[$alias][0] ?? $alias);
    }

    /** @return list<array{value: string, label: string}> */
    public static function opcoesTipos(): array
    {
        return collect(self::TIPOS)
            ->map(fn (array $t, string $alias) => ['value' => $alias, 'label' => $t[0]])
            ->sortBy('label')
            ->values()
            ->all();
    }
}
