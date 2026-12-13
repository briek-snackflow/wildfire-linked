<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Online staat Caddy (en cloudflared) voor Laravel. Enkel die interne adressen mogen zeggen
        // wie de bezoeker is en dat het https was. Zo telt de limiet op Webmention per echte bezoeker.
        $middleware->trustProxies(at: ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Comunica of de pod antwoordt niet (bv. nog niet gestart, of de pod is leeg).
        $exceptions->render(fn (ConnectionException|RequestException $e) => response()->json(
            ['message' => 'De data is nu niet bereikbaar. Draait de pod en is scripts/load.sh uitgevoerd?'],
            503,
        ));
    })->create();
