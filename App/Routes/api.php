<?php

declare(strict_types=1);

use App\Controllers\IncapacidadController;
use App\Helpers\JsonResponse;
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * ── Definición de rutas (endpoints) de ms-incapacidades ──
 *   Método  Ruta                            Descripción
 *   GET     /                               Estado del servicio (pública)
 *   GET     /incapacidades                  Listar / buscar (empleado, fecha, estado, tipo)
 *   GET     /incapacidades/catalogos        Tipos y estados disponibles
 *   GET     /incapacidades/{id}             Consultar una incapacidad
 *   POST    /incapacidades                  Registrar incapacidad
 *   PUT     /incapacidades/{id}             Editar fechas, observaciones y estado
 *   PATCH   /incapacidades/{id}/finalizar   Finalizar incapacidad
 * Todo el grupo está protegido por AuthMiddleware (requiere token válido).
 */
return function (App $app): void {
    // ── Estado del servicio ──
    $app->get('/', function (Request $request, Response $response): Response {
        return JsonResponse::success($response, 'ms-incapacidades en funcionamiento', [
            'servicio' => 'ms-incapacidades',
            'version'  => '1.0.0',
        ]);
    });

    // ── Grupo protegido /incapacidades ──
    $app->group('/incapacidades', function (RouteCollectorProxy $grupo): void {
        $grupo->get('', [IncapacidadController::class, 'index']);
        $grupo->get('/catalogos', [IncapacidadController::class, 'catalogos']);
        $grupo->get('/{id:[0-9]+}', [IncapacidadController::class, 'show']);
        $grupo->post('', [IncapacidadController::class, 'store']);
        $grupo->put('/{id:[0-9]+}', [IncapacidadController::class, 'update']);
        $grupo->patch('/{id:[0-9]+}/finalizar', [IncapacidadController::class, 'finalizar']);
    })->add(new AuthMiddleware());
};
