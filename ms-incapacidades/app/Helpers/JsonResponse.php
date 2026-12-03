<?php

declare(strict_types=1);

namespace App\Helpers;

use Psr\Http\Message\ResponseInterface as Response;

/**
 * ── Respuestas JSON estandarizadas ──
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
    public static function error(Response $response, string $message, int $status = 400, array $errors = []): Response
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return self::write($response, $payload, $status);
    }

    // ── Escritura del cuerpo JSON y cabeceras ──
    private static function write(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
