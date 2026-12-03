<?php

declare(strict_types=1);

use App\Controllers\SeguimientoController;
use App\Helpers\JsonResponse;
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * ── Definición de rutas (endpoints) de ms-seguimiento ──
 *   Método  Ruta                                   Descripción
 *   GET     /                                      Estado del servicio (pública)
 *   GET     /seguimientos                          Listar (incapacidad_id, estado, usuario)
 *   GET     /seguimientos/incapacidad/{id}         Historial completo de una incapacidad
 *   POST    /seguimientos                          Registrar seguimiento
 *   PATCH   /seguimientos/incapacidad/{id}/estado  Actualizar estado de la incapacidad
 * Todo el grupo está protegido por AuthMiddleware (requiere token válido).
 */
return function (App $app): void {
    // ── Estado del servicio ──
    $app->get('/', function (Request $request, Response $response): Response {
        return JsonResponse::success($response, 'ms-seguimiento en funcionamiento', [
            'servicio' => 'ms-seguimiento',
            'version'  => '1.0.0',
        ]);
    });

    // ── Grupo protegido /seguimientos ──
    $app->group('/seguimientos', function (RouteCollectorProxy $grupo): void {
        $grupo->get('', [SeguimientoController::class, 'index']);
        $grupo->get('/incapacidad/{id:[0-9]+}', [SeguimientoController::class, 'historial']);
        $grupo->post('', [SeguimientoController::class, 'store']);
        $grupo->patch('/incapacidad/{id:[0-9]+}/estado', [SeguimientoController::class, 'actualizarEstado']);
    })->add(new AuthMiddleware());
};
