<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\JsonResponse;
use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

/**
 * ── Validación de sesión (token simple) ──
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        // ── 1. Existencia del token ──
        $token = self::extraerToken($request);
        if ($token === null) {
            return self::rechazar('Debe iniciar sesión para acceder a este recurso', 401);
        }

        // ── 2 y 3. Token registrado y sesión activa ──
        $usuario = Usuario::where('token', $token)->first();
        if ($usuario === null || !$usuario->sesion_activa) {
            return self::rechazar('La sesión no es válida o ya fue cerrada. Inicie sesión nuevamente', 401);
        }

        // ── 4. Usuario habilitado ──
        if ($usuario->estado !== 'activo') {
            return self::rechazar('El usuario se encuentra inactivo', 403);
        }

        // ── Acceso concedido: se continúa hacia el controlador ──
        return $handler->handle($request->withAttribute('usuario', $usuario));
    }

    // ── Lectura del token desde la cabecera Authorization ──
    private static function extraerToken(Request $request): ?string
    {
        $cabecera = $request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(\S+)$/i', $cabecera, $coincidencia) === 1) {
            return $coincidencia[1];
        }

        return null;
    }

    // ── Respuesta de acceso denegado ──
    private static function rechazar(string $mensaje, int $status): Response
    {
        return JsonResponse::error(new SlimResponse(), $mensaje, $status);
    }
}
