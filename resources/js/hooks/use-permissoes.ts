import { usePage } from '@inertiajs/react';

/** Atalhos de perfil para esconder/mostrar ações. O backend sempre valida de novo. */
export function usePermissoes() {
    const { user, naipeLiderado } = usePage().props.auth;

    const admin = user.perfil === 'admin';
    const regente = user.perfil === 'regente';
    const secretaria = user.perfil === 'secretaria';
    // Chefe de naipe só acessa enquanto o coralista dele lidera um naipe.
    const chefeNaipe = user.perfil === 'chefe_naipe' && naipeLiderado !== null;

    return {
        admin,
        regente,
        secretaria,
        chefeNaipe,
        gerenciaUsuarios: admin,
        gerenciaCoralistas: admin || regente || secretaria,
        veCoralistas: admin || regente || secretaria || chefeNaipe,
        gerenciaEnsaios: admin || regente || secretaria,
        veEnsaios: admin || regente || secretaria || chefeNaipe,
        enviaWhatsapp: admin || regente || secretaria,
        veRepertorio: admin || regente || secretaria || chefeNaipe,
        veEventos: admin || regente || secretaria || chefeNaipe,
        veAvisos: admin || regente || secretaria || chefeNaipe,
    };
}
