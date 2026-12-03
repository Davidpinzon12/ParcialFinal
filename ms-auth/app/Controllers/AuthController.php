<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\JsonResponse;
use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * ── Controlador de autenticación ──
 */
final class AuthController
{
    /**
     * ── Inicio de sesión: valida credenciales, genera token y activa la sesión ──
     */
    public function login(Request $request, Response $response): Response
    {
        $datos = (array) ($request->getParsedBody() ?? []);
        $login = trim((string) ($datos['usuario'] ?? ''));
        $contrasena = (string) ($datos['contrasena'] ?? '');

        // ── Validación de campos obligatorios ──
        $errores = [];
        if ($login === '') {
            $errores['usuario'] = 'Ingrese su usuario o correo';
        }
        if ($contrasena === '') {
            $errores['contrasena'] = 'Ingrese su contraseña';
        }
        if ($errores !== []) {
            return JsonResponse::error($response, 'Complete los datos de acceso', 422, $errores);
        }

        // ── Búsqueda por usuario o correo y verificación de contraseña ──
        $usuario = Usuario::where('usuario', $login)->orWhere('correo', $login)->first();
        if ($usuario === null || !$this->verificarContrasena($usuario, $contrasena)) {
            return JsonResponse::error($response, 'Usuario o contraseña incorrectos', 401);
        }

        if ($usuario->estado !== 'activo') {
            return JsonResponse::error($response, 'El usuario está inactivo. Contacte al administrador', 403);
        }

        // ── Generación del token simple y activación de la sesión ──
        $usuario->token = bin2hex(random_bytes(32));
        $usuario->sesion_activa = true;
        $usuario->save();

        return JsonResponse::success($response, "Bienvenido, {$usuario->nombre}", [
            'token'   => $usuario->token,
            'usuario' => $usuario->perfil(),
        ]);
    }

    /**
     * ── Cierre de sesión: invalida el token ──
     */
    public function logout(Request $request, Response $response): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');
        $usuario->token = null;
        $usuario->sesion_activa = false;
        $usuario->save();

        return JsonResponse::success($response, 'Sesión cerrada correctamente');
    }

    /**
     * ── Validación de sesión: confirma que el token sigue vigente ──
     */
    public function validar(Request $request, Response $response): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');

        return JsonResponse::success($response, 'Sesión activa', ['usuario' => $usuario->perfil()]);
    }

    // ── Verificación de contraseña (con migración automática a hash) ──
    private function verificarContrasena(Usuario $usuario, string $contrasena): bool
    {
        $almacenada = (string) $usuario->contrasena;

        if (!empty(password_get_info($almacenada)['algo'])) {
            return password_verify($contrasena, $almacenada);
        }

        if (hash_equals($almacenada, $contrasena)) {
            $usuario->contrasena = password_hash($contrasena, PASSWORD_BCRYPT);

            return true;
        }

        return false;
    }
}
