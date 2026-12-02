<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

/**
 * ── Middleware CORS (Cross-Origin Resource Sharing) ──
 * El frontend se ejecuta en un origen distinto (ej. http://localhost:8080) al de
 * este microservicio (ej. http://localhost:8001). Por seguridad, el navegador
 * bloquea esas peticiones a menos que el servidor responda con cabeceras CORS.
 * Además, antes de un POST/PUT/PATCH con JSON el navegador envía una petición
 * previa "OPTIONS" (preflight); aquí se responde de inmediato con 204.
 */
final class CorsMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        // ── Preflight OPTIONS: se responde sin pasar por las rutas ──
        $response = strtoupper($request->getMethod()) === 'OPTIONS'
            ? new SlimResponse(204)
            : $handler->handle($request);

        // ── Cabeceras que autorizan al frontend ──
        // CORS_ORIGIN puede restringirse en .env a la URL exacta del frontend.
        return $response
            ->withHeader('Access-Control-Allow-Origin', $_ENV['CORS_ORIGIN'] ?? '*')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, X-Requested-With')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
