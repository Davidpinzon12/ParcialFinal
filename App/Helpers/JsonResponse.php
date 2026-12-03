<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;

/**
 * ── Respuestas JSON estandarizadas ──
 * Todas las respuestas del microservicio comparten la misma estructura para que
 * el frontend pueda procesarlas siempre igual:
 *   Éxito: { "success": true,  "message": "...", "data": {...} }
 *   Error: { "success": false, "message": "...", "errors": { "campo": "detalle" } }
 * Centralizar esto evita repetir json_encode y cabeceras en cada controlador.
 */
final class JsonResponse
{
    // ── Respuesta exitosa (200 OK, 201 Created...) ──
    public static function success(Response $response, string $message, mixed $data = null, int $status = 200): Response
    {
        $payload = ['success' => true, 'message' => $message];
        if ($data !== null) {
            $payload['data'] = $data;
        }

        return self::write($response, $payload, $status);
    }

    // ── Respuesta de error (400, 401, 404, 409, 422...) ──
    // $errors permite indicar el error de cada campo del formulario, por ejemplo:
    // ['correo' => 'El correo ya está registrado'].
    public static function error(Response $response, string $message, int $status = 400, array $errors = []): Response
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return self::write($response, $payload, $status);
    }

    // ── Escritura del cuerpo JSON y cabeceras ──
    // JSON_UNESCAPED_UNICODE conserva tildes y eñes legibles (á, ñ) en la respuesta.
    private static function write(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
