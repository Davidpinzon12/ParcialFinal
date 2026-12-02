<?php

declare(strict_types=1);

namespace App\Config;

use Illuminate\Database\QueryException;
use PDOException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Throwable;

/**
 * ── Manejador global de errores en formato JSON ──
 * Por defecto Slim responde los errores con HTML. Como este microservicio es una
 * API REST, TODA respuesta (incluidos los errores) debe ser JSON. Esta clase
 * registra un manejador que captura cualquier excepción y la convierte en:
 *     { "success": false, "message": "..." }
 * con el código HTTP adecuado (404, 405, 500...).
 */
final class ErrorHandler
{
    public static function register(App $app): void
    {
        // APP_DEBUG=true agrega el detalle técnico del error (útil en desarrollo).
        $debug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $errorMiddleware = $app->addErrorMiddleware($debug, true, true);
        $factory = $app->getResponseFactory();

        // ── Conversión de excepciones a respuestas JSON ──
        $errorMiddleware->setDefaultErrorHandler(
            function (ServerRequestInterface $request, Throwable $exception, bool $displayErrorDetails) use ($factory): ResponseInterface {
                // match(true) evalúa cada condición en orden y toma la primera verdadera.
                [$status, $message] = match (true) {
                    $exception instanceof HttpNotFoundException => [404, 'Recurso no encontrado: ' . $request->getUri()->getPath()],
                    $exception instanceof HttpMethodNotAllowedException => [405, 'Método HTTP no permitido para esta ruta'],
                    $exception instanceof HttpException => [$exception->getCode(), $exception->getMessage()],
                    $exception instanceof QueryException, $exception instanceof PDOException => [500, 'Error de conexión o de consulta en la base de datos'],
                    default => [500, 'Error interno del servidor'],
                };

                $payload = ['success' => false, 'message' => $message];
                if ($displayErrorDetails && $status >= 500) {
                    $payload['detalle'] = $exception->getMessage();
                }

                $response = $factory->createResponse($status);
                $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

                return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
            }
        );
    }
}
