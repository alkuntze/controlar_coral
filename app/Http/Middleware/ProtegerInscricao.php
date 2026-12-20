<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cabeçalhos de segurança da página pública de inscrição. */
class ProtegerInscricao
{
    public function handle(Request $request, Closure $next): Response
    {
        $resposta = $next($request);

        // Ninguém embute o formulário em outro site para colher dados no lugar dele.
        $resposta->headers->set('X-Frame-Options', 'DENY');
        $resposta->headers->set('Content-Security-Policy', "frame-ancestors 'none'");
        $resposta->headers->set('X-Content-Type-Options', 'nosniff');
        $resposta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if (! $request->routeIs('inscricao.imagem')) {
            $resposta->headers->set('Cache-Control', 'no-store, private');
        }

        return $resposta;
    }
}
