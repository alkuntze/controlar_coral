import Swal from 'sweetalert2';
import type { SweetAlertOptions } from 'sweetalert2';

/**
 * Todos os alertas do sistema passam por aqui (SweetAlert2 com o visual do app).
 * - avisarSucesso: toast discreto que some sozinho.
 * - avisarErro: modal que pede confirmação de leitura.
 * - confirmar: pergunta antes de ações (destrutivas ou não).
 */

const classes = (botao: 'primario' | 'perigo') => ({
    confirmButton: `swal-botao swal-botao-${botao}`,
    cancelButton: 'swal-botao swal-botao-secundario',
});

const modal = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    customClass: classes('primario'),
});

const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export function avisarSucesso(mensagem: string): void {
    void toast.fire({ icon: 'success', title: mensagem });
}

export function avisarErro(
    mensagem: string,
    titulo = 'Não foi possível concluir',
): void {
    void modal.fire({
        icon: 'error',
        title: titulo,
        text: mensagem,
        confirmButtonText: 'Entendi',
    });
}

/** Aviso curto quando o formulário tem campos a corrigir (os campos ficam destacados). */
export function avisarCamposInvalidos(quantidade: number): void {
    void toast.fire({
        icon: 'error',
        title:
            quantidade > 1
                ? `Revise os ${quantidade} campos destacados em vermelho.`
                : 'Revise o campo destacado em vermelho.',
        timer: 4500,
    });
}

type Confirmacao = {
    titulo: string;
    texto?: string;
    /** Texto do botão de confirmação. */
    botao?: string;
    /** Texto do botão de desistir (troque quando "Cancelar" confundir com a ação). */
    botaoVoltar?: string;
    /** Ação destrutiva: botão vermelho e foco em "Cancelar". */
    perigo?: boolean;
};

export async function confirmar({
    titulo,
    texto,
    botao = 'Confirmar',
    botaoVoltar = 'Cancelar',
    perigo = false,
}: Confirmacao): Promise<boolean> {
    const opcoes: SweetAlertOptions = {
        icon: perigo ? 'warning' : 'question',
        title: titulo,
        text: texto,
        showCancelButton: true,
        confirmButtonText: botao,
        cancelButtonText: botaoVoltar,
        focusCancel: perigo,
        customClass: classes(perigo ? 'perigo' : 'primario'),
    };

    const resultado = await modal.fire(opcoes);

    return resultado.isConfirmed;
}
