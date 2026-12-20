import type { FormComponentRef } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { ComponentProps, FormEvent } from 'react';
import { avisarCamposInvalidos } from '@/lib/alertas';

type Campo = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

type Props = ComponentProps<typeof Form> & {
    /** Mostra "Campos com * são obrigatórios" quando há campo obrigatório. Padrão: true. */
    legenda?: boolean;
};

/** Nome do campo no formulário. Campos compostos (ex.: DataInput) indicam o nome em data-campo. */
function nomeDoCampo(campo: Campo): string | undefined {
    return campo.name || campo.dataset.campo || undefined;
}

/** Mensagem em pt-BR para o erro de validação do navegador. */
function mensagem(campo: Campo): string {
    const v = campo.validity;

    if (v.valueMissing) {
        if (campo.type === 'radio') {
            return 'Escolha uma opção.';
        }

        return campo instanceof HTMLSelectElement
            ? 'Selecione uma opção.'
            : campo.type === 'file'
              ? 'Escolha um arquivo.'
              : 'Preencha este campo.';
    }

    if (v.typeMismatch && campo.type === 'email') {
        return 'Informe um e-mail válido, como nome@exemplo.com.';
    }

    if (v.tooShort && 'minLength' in campo) {
        return `Use pelo menos ${campo.minLength} caracteres.`;
    }

    return campo.validationMessage;
}

/** Leva a pessoa até o primeiro campo com erro (útil no celular, em formulários longos). */
function focar(campo: Element | null | undefined): void {
    if (!(campo instanceof HTMLElement)) {
        return;
    }

    campo.scrollIntoView({ behavior: 'smooth', block: 'center' });
    campo.focus({ preventScroll: true });
}

/**
 * <Form> do Inertia com a validação padronizada do sistema:
 * - troca o balão nativo do navegador pela mensagem em vermelho abaixo do campo (InputError);
 * - destaca o campo, leva o foco ao primeiro erro e avisa com um toast;
 * - limpa o erro do campo assim que a pessoa corrige;
 * - faz o mesmo com os erros que voltam do servidor.
 * Os campos obrigatórios ganham asterisco pelo CSS (resources/css/app.css).
 */
export default function Formulario({
    legenda = true,
    onError,
    children,
    ...props
}: Props) {
    const form = useRef<FormComponentRef>(null);
    const marcador = useRef<HTMLSpanElement>(null);
    const invalidos = useRef<Campo[]>([]);
    const [temObrigatorio, setTemObrigatorio] = useState(false);

    // Legenda só quando há campo obrigatório (que pode aparecer/sumir, ex.: senha ao editar).
    useEffect(() => {
        const formulario = marcador.current?.closest('form');

        if (!formulario) {
            return;
        }

        const verificar = () =>
            setTemObrigatorio(Boolean(formulario.querySelector('[required]')));
        const observador = new MutationObserver(verificar);

        verificar();
        observador.observe(formulario, {
            subtree: true,
            childList: true,
            attributeFilter: ['required'],
        });

        return () => observador.disconnect();
    }, []);

    // O navegador dispara "invalid" para cada campo, em sequência, antes de cancelar o envio.
    const aoInvalidar = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const campo = e.target as Campo;
        const nome = nomeDoCampo(campo);

        if (nome) {
            form.current?.setError(nome, mensagem(campo));
        }

        if (invalidos.current.push(campo) === 1) {
            setTimeout(() => {
                focar(invalidos.current[0]);
                // Opções de um mesmo grupo (radio) contam como um campo só.
                avisarCamposInvalidos(
                    new Set(invalidos.current.map((c) => nomeDoCampo(c) ?? c))
                        .size,
                );
                invalidos.current = [];
            });
        }
    };

    const aoCorrigir = (e: FormEvent<HTMLFormElement>) => {
        const nome = nomeDoCampo(e.target as Campo);

        if (nome && form.current?.errors[nome as never]) {
            form.current.clearErrors(nome);
        }
    };

    // Checkbox do Radix: o campo escondido só recebe "click", sem "input".
    const aoMarcar = (e: FormEvent<HTMLFormElement>) => {
        if (e.target instanceof HTMLInputElement) {
            aoCorrigir(e);
        }
    };

    const aoReceberErros: Props['onError'] = (erros) => {
        onError?.(erros);

        requestAnimationFrame(() => {
            const formulario = marcador.current?.closest('form');
            const erro = formulario?.querySelector('[data-erro]');
            focar(
                erro?.parentElement?.querySelector(
                    'input:not([type=hidden]), select, textarea',
                ),
            );
            avisarCamposInvalidos(Object.keys(erros).length);
        });
    };

    return (
        <Form
            ref={form}
            {...props}
            onInvalidCapture={aoInvalidar}
            onInputCapture={aoCorrigir}
            onClickCapture={aoMarcar}
            onError={aoReceberErros}
        >
            {(slot) => (
                <>
                    {legenda && temObrigatorio && (
                        <p className="col-span-full text-xs text-muted-foreground">
                            Campos com{' '}
                            <span className="text-red-600 dark:text-red-400">
                                *
                            </span>{' '}
                            são obrigatórios.
                        </p>
                    )}
                    {typeof children === 'function' ? children(slot) : children}
                    <span ref={marcador} hidden />
                </>
            )}
        </Form>
    );
}
