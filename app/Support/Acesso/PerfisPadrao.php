<?php

namespace App\Support\Acesso;

/**
 * Perfis com que todo coral nasce. Reproduzem as regras dos perfis fixos anteriores
 * (admin, regente, secretaria, chefe_naipe), mais o Diretor (como a regência) e o Pastor, só de consulta.
 */
final class PerfisPadrao
{
    /**
     * `chave` é o perfil fixo antigo equivalente, usado para migrar os usuários.
     *
     * @return list<array{chave: string, nome: string, descricao: string, permissoes: list<string>, so_proprio_naipe: bool, administrador: bool}>
     */
    public static function definicoes(): array
    {
        $tudo = Permissoes::todas();
        $semAdministracao = array_values(array_diff($tudo, ['usuarios.gerenciar', 'usuarios.perfis', 'log.ver']));

        return [
            [
                'chave' => 'admin',
                'nome' => 'Administrador',
                'descricao' => 'Acesso total ao coral, inclusive usuários, perfis e log.',
                'permissoes' => $tudo,
                'so_proprio_naipe' => false,
                'administrador' => true,
            ],
            [
                'chave' => 'regente',
                'nome' => 'Regente',
                'descricao' => 'Dia a dia do coral: coralistas, naipes, agenda, chamada, repertório, eventos e avisos.',
                'permissoes' => $semAdministracao,
                'so_proprio_naipe' => false,
                'administrador' => false,
            ],
            [
                'chave' => 'diretor',
                'nome' => 'Diretor',
                'descricao' => 'Direção do coral: o mesmo acesso da regência, inclusive inscrições e teste de voz.',
                'permissoes' => $semAdministracao,
                'so_proprio_naipe' => false,
                'administrador' => false,
            ],
            [
                'chave' => 'secretaria',
                'nome' => 'Secretária',
                'descricao' => 'Como a regência, inclusive a chamada de todos os naipes, mas sem mexer na estrutura dos naipes.',
                'permissoes' => array_values(array_diff($semAdministracao, ['naipes.gerenciar'])),
                'so_proprio_naipe' => false,
                'administrador' => false,
            ],
            [
                'chave' => 'chefe_naipe',
                'nome' => 'Chefe de naipe',
                'descricao' => 'Só o naipe que lidera: chamadas (ensaios e eventos), ausências, confirmações e avisos do naipe.',
                'permissoes' => [
                    'coralistas.ver', 'coralistas.exportar',
                    'naipes.ver',
                    'ensaios.ver', 'ensaios.chamada',
                    'ausencias.ver', 'ausencias.lancar', 'ausencias.excluir',
                    'frequencia.ver',
                    'repertorio.ver',
                    'eventos.ver', 'eventos.confirmar', 'eventos.chamada',
                    'avisos.ver', 'avisos.cadastrar',
                ],
                'so_proprio_naipe' => true,
                'administrador' => false,
            ],
            [
                'chave' => 'pastor',
                'nome' => 'Pastor',
                'descricao' => 'Consulta da agenda, frequência, repertório, eventos e avisos. Sem dados pessoais dos coralistas.',
                'permissoes' => ['ensaios.ver', 'frequencia.ver', 'repertorio.ver', 'eventos.ver', 'avisos.ver'],
                'so_proprio_naipe' => false,
                'administrador' => false,
            ],
        ];
    }
}
