<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\JsonResponse;
use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * ── Controlador de autenticación ──
 * Implementa los requerimientos 8.1.1 (inicio de sesión), 8.1.2 (cierre de sesión)
 * y 8.1.3 (validación de sesión) usando tokens simples guardados en la base de datos.
 */
final class AuthController
{
    /**
     * ── Inicio de sesión: valida credenciales, genera token y activa la sesión ──
     * Flujo (requerimiento 8.1.1):
     *   1. Se reciben "usuario" (puede ser el usuario o el correo) y "contrasena".
     *   2. Se valida que no vengan vacíos (422 si faltan datos).
     *   3. Se busca el usuario por nombre de usuario O por correo.
     *   4. Si las credenciales son correctas: se genera un token aleatorio,
     *      se marca sesion_activa = 1 y se devuelve el token + datos del usuario.
     *   5. Si son incorrectas: se responde 401 con un mensaje de error genérico
     *      (no se indica cuál dato falló para no dar pistas a un atacante).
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
        // random_bytes(32) produce 32 bytes criptográficamente seguros; bin2hex los
        // convierte en un texto de 64 caracteres hexadecimales imposible de adivinar.
        // Al iniciar sesión de nuevo se reemplaza el token anterior (sesión única).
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
     * Flujo (requerimiento 8.1.2): el AuthMiddleware ya validó el token, así que aquí
     * solo se borra el token y se marca sesion_activa = 0. Desde ese momento el token
     * deja de funcionar en TODOS los microservicios, porque todos lo validan contra
     * esta misma tabla.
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
     * El frontend llama a este endpoint al cargar el panel para comprobar que la
     * sesión guardada en el navegador sigue activa (requerimiento 8.1.3).
     */
    public function validar(Request $request, Response $response): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');

        return JsonResponse::success($response, 'Sesión activa', ['usuario' => $usuario->perfil()]);
    }

    // ── Verificación de contraseña (con migración automática a hash) ──
    // Los datos iniciales entregados guardan las contraseñas en texto plano
    // ('admin123'). Buena práctica: guardarlas cifradas con password_hash (bcrypt).
    //   - Si la contraseña almacenada ya es un hash, se usa password_verify.
    //   - Si está en texto plano y coincide, se acepta y se reemplaza por su hash,
    //     de modo que después del primer inicio de sesión queda protegida.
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
