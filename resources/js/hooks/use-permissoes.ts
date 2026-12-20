import { usePage } from '@inertiajs/react';

/**
 * Permissões do usuário no coral atual, para esconder/mostrar menus e ações.
 * Vêm do perfil de acesso (App\Support\Acesso\Permissoes). O backend sempre valida de novo.
 */
export function usePermissoes() {
    const { permissoes, administraCoral, administradorGeral } =
        usePage().props.auth;

    const pode = (chave: string) => permissoes.includes(chave);

    return {
        pode,
        admin: administraCoral,
        administradorGeral,
        gerenciaUsuarios: pode('usuarios.gerenciar'),
        gerenciaPerfis: pode('usuarios.perfis'),
        veLog: pode('log.ver'),
        veCoralistas: pode('coralistas.ver'),
        veNaipes: pode('naipes.ver'),
        veEnsaios: pode('ensaios.ver'),
        veAusencias: pode('ausencias.ver'),
        veFrequencia: pode('frequencia.ver'),
        veRepertorio: pode('repertorio.ver'),
        veEventos: pode('eventos.ver'),
        veAvisos: pode('avisos.ver'),
        enviaWhatsapp: pode('whatsapp.enviar'),
        veInscricoes: pode('inscricoes.ver'),
        testaVoz: pode('coralistas.teste_voz'),
    };
}
