<?php

use App\Http\Middleware\DefinirCoral;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Atrás do proxy do EasyPanel (HTTPS termina nele): sem isso, as URLs e os assets saem em http://.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias(['coral' => DefinirCoral::class]);

        // O coral precisa estar definido antes de o Laravel buscar os registros da URL ({evento}, {obra}…):
        // o escopo PertenceAoCoral depende dele. Fica depois do login (Authenticate vem antes na lista).
        $middleware->prependToPriorityList(SubstituteBindings::class, DefinirCoral::class);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Formulário público aberto por muito tempo: volta para ele (o que foi digitado continua) em vez da página de erro.
        $exceptions->respond(function (Response $resposta, Throwable $e, Request $request) {
            return $resposta->getStatusCode() === 419 && $request->routeIs('inscricao.*')
                ? back()->with('erro', 'A página ficou aberta por muito tempo. Envie de novo, por favor.')
                : $resposta;
        });
    })->create();
