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
 * Protege las rutas privadas. Antes de ejecutar el controlador verifica:
 *   1. Que la petición traiga un token (cabecera "Authorization: Bearer <token>").
 *   2. Que el token exista en la tabla usuarios.
 *   3. Que la sesión esté activa (sesion_activa = 1).
 *   4. Que el usuario esté en estado "activo".
 * En este microservicio la tabla usuarios NO es propia: se consulta mediante la
 * conexión de solo lectura "auth" (ver app/Models/Usuario.php y app/Config/Database.php).
 * Así se valida la sesión sin que los microservicios se comuniquen entre sí.
 * Si algo falla responde 401/403 en JSON y el controlador NUNCA se ejecuta.
 * Si todo es correcto, el usuario autenticado se adjunta a la petición como
 * atributo "usuario" para que los controladores sepan quién hace la acción.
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
    // Formato esperado: "Authorization: Bearer 3f9a...". Se usa una expresión
    // regular para separar la palabra "Bearer" del valor del token.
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
