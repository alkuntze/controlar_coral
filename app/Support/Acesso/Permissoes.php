<?php

namespace App\Support\Acesso;

/**
 * Catálogo das permissões que um perfil de acesso pode receber: módulo → ações.
 * A chave gravada no perfil é "modulo.acao" (ex.: "coralistas.editar").
 * Permissão nova entra aqui e nos perfis iniciais (PerfisPadrao).
 */
final class Permissoes
{
    /** @var array<string, array{rotulo: string, acoes: array<string, string>}> */
    public const MODULOS = [
        'coralistas' => ['rotulo' => 'Coralistas', 'acoes' => [
            'ver' => 'Ver lista e fichas',
            'cadastrar' => 'Cadastrar',
            'editar' => 'Editar e mudar situação',
            'importar' => 'Importar planilha',
            'exportar' => 'Exportar (CSV e PDF)',
            'dados_pessoais' => 'Dados pessoais (LGPD: baixar e excluir)',
            'teste_voz' => 'Registrar teste de voz',
        ]],
        'inscricoes' => ['rotulo' => 'Inscrições de interessados', 'acoes' => [
            'ver' => 'Ver, exportar e divulgar',
            'gerenciar' => 'Analisar, aprovar e excluir',
            'configurar' => 'Período e página de inscrição',
        ]],
        'naipes' => ['rotulo' => 'Naipes', 'acoes' => [
            'ver' => 'Ver',
            'gerenciar' => 'Subnaipes e líderes',
        ]],
        'ensaios' => ['rotulo' => 'Ensaios', 'acoes' => [
            'ver' => 'Ver agenda e chamadas',
            'cadastrar' => 'Cadastrar',
            'editar' => 'Editar e cancelar',
            'excluir' => 'Excluir',
            'chamada' => 'Fazer chamada',
        ]],
        'ausencias' => ['rotulo' => 'Ausências avisadas', 'acoes' => [
            'ver' => 'Ver',
            'lancar' => 'Lançar',
            'excluir' => 'Excluir',
        ]],
        'frequencia' => ['rotulo' => 'Frequência', 'acoes' => [
            'ver' => 'Ver e exportar',
        ]],
        'repertorio' => ['rotulo' => 'Repertório', 'acoes' => [
            'ver' => 'Ver obras e arquivos',
            'cadastrar' => 'Cadastrar',
            'editar' => 'Editar (arquivos e solistas)',
            'excluir' => 'Excluir',
        ]],
        'eventos' => ['rotulo' => 'Eventos e celebrações', 'acoes' => [
            'ver' => 'Ver',
            'cadastrar' => 'Cadastrar',
            'editar' => 'Editar dados do evento',
            'escala' => 'Setlist e escala',
            'palco' => 'Mapa do palco',
            'excluir' => 'Excluir',
            'confirmar' => 'Lançar confirmação de presença',
            'chamada' => 'Fazer chamada (depois do evento)',
        ]],
        'avisos' => ['rotulo' => 'Avisos', 'acoes' => [
            'ver' => 'Ver',
            'cadastrar' => 'Cadastrar (e editar os próprios)',
            'editar' => 'Editar e excluir avisos de outros',
            'email' => 'Enviar por e-mail',
        ]],
        'whatsapp' => ['rotulo' => 'WhatsApp', 'acoes' => [
            'enviar' => 'Montar e enviar mensagens',
            'grupos' => 'Cadastrar grupos',
        ]],
        'usuarios' => ['rotulo' => 'Usuários e perfis', 'acoes' => [
            'gerenciar' => 'Usuários do coral',
            'perfis' => 'Perfis de acesso',
        ]],
        'log' => ['rotulo' => 'Log do sistema', 'acoes' => [
            'ver' => 'Ver e exportar',
        ]],
    ];

    /** @return list<string> todas as chaves, na ordem do catálogo */
    public static function todas(): array
    {
        $chaves = [];

        foreach (self::MODULOS as $modulo => $dados) {
            foreach (array_keys($dados['acoes']) as $acao) {
                $chaves[] = "{$modulo}.{$acao}";
            }
        }

        return $chaves;
    }

    /**
     * Só as chaves conhecidas, sem repetição e na ordem do catálogo.
     *
     * @param  array<int, mixed>  $chaves
     * @return list<string>
     */
    public static function filtrar(array $chaves): array
    {
        return array_values(array_intersect(self::todas(), $chaves));
    }

    /** @return list<array{modulo: string, rotulo: string, acoes: list<array{chave: string, rotulo: string}>}> */
    public static function paraTela(): array
    {
        return array_map(fn (string $modulo) => [
            'modulo' => $modulo,
            'rotulo' => self::MODULOS[$modulo]['rotulo'],
            'acoes' => array_map(
                fn (string $acao) => ['chave' => "{$modulo}.{$acao}", 'rotulo' => self::MODULOS[$modulo]['acoes'][$acao]],
                array_keys(self::MODULOS[$modulo]['acoes']),
            ),
        ], array_keys(self::MODULOS));
    }

    public static function rotulo(string $chave): string
    {
        [$modulo, $acao] = explode('.', $chave, 2) + [1 => ''];

        return isset(self::MODULOS[$modulo]['acoes'][$acao])
            ? self::MODULOS[$modulo]['rotulo'].': '.self::MODULOS[$modulo]['acoes'][$acao]
            : $chave;
    }
}
