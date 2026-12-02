import { usePage } from '@inertiajs/react';

/** Atalhos de perfil para esconder/mostrar ações. O backend sempre valida de novo. */
export function usePermissoes() {
    const { user, naipeLiderado } = usePage().props.auth;

    const admin = user.perfil === 'admin';
    const regente = user.perfil === 'regente';
    // Chefe de naipe só acessa enquanto o coralista dele lidera um naipe.
    const chefeNaipe = user.perfil === 'chefe_naipe' && naipeLiderado !== null;

    return {
        admin,
        regente,
        chefeNaipe,
        gerenciaUsuarios: admin,
        gerenciaCoralistas: admin || regente,
        veCoralistas: admin || regente || chefeNaipe,
        gerenciaEnsaios: admin || regente,
        veEnsaios: admin || regente || chefeNaipe,
    };
}
