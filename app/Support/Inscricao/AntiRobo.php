<?php

namespace App\Support\Inscricao;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/**
 * Proteção simples contra robôs, sem serviço externo: um campo que só robô preenche e a hora
 * (cifrada) em que o formulário foi aberto. Quem cai aqui vê a confirmação, mas nada é gravado.
 */
final class AntiRobo
{
    /** Invisível na página. Nome que os navegadores não preenchem sozinhos. */
    public const ISCA = 'assunto_do_contato';

    public const INICIO = 'formulario';

    private const SEGUNDOS_MINIMOS = 3;

    public static function marca(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    public static function pareceRobo(Request $request): bool
    {
        if (filled($request->input(self::ISCA))) {
            return true;
        }

        try {
            $inicio = (int) Crypt::decryptString((string) $request->input(self::INICIO));
        } catch (DecryptException) {
            return true;
        }

        return now()->getTimestamp() - $inicio < self::SEGUNDOS_MINIMOS;
    }
}
