<?php

namespace App\Exceptions;

use LogicException;

/**
 * Consulta a dados de coral sem coral definido numa requisição web. É um erro de programação:
 * a regra é falhar em vez de trazer dados de todos os corais.
 */
class CoralNaoDefinido extends LogicException
{
    public function __construct(string $modelo)
    {
        parent::__construct("Consulta a {$modelo} sem coral definido.");
    }
}
