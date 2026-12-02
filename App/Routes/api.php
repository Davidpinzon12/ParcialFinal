<?php

declare(strict_types=1);

use App\Controllers\EmpleadoController;
use App\Helpers\JsonResponse;
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * ── Definición de rutas (endpoints) de ms-empleados ──
 *   Método  Ruta                     Descripción
 *   GET     /                        Estado del servicio (pública)
 *   GET     /empleados               Listar / buscar (documento, area, estado, buscar)
 *   GET     /empleados/areas         Áreas registradas
 *   GET     /empleados/{id}          Consultar un empleado
 *   POST    /empleados               Crear empleado
 *   PUT     /empleados/{id}          Editar empleado
 *   PATCH   /empleados/{id}/estado   Cambiar estado (activo/inactivo)
 * Todo el grupo /empleados está protegido por AuthMiddleware (requiere token).
 * {id:[0-9]+} es una restricción: el parámetro solo acepta números.
 */
return function (App $app): void {
    // ── Estado del servicio ──
    $app->get('/', function (Request $request, Response $response): Response {
        return JsonResponse::success($response, 'ms-empleados en funcionamiento', [
            'servicio' => 'ms-empleados',
            'version'  => '1.0.0',
        ]);
    });

    // ── Grupo protegido /empleados ──
    $app->group('/empleados', function (RouteCollectorProxy $grupo): void {
        $grupo->get('', [EmpleadoController::class, 'index']);
        $grupo->get('/areas', [EmpleadoController::class, 'areas']);
        $grupo->get('/{id:[0-9]+}', [EmpleadoController::class, 'show']);
        $grupo->post('', [EmpleadoController::class, 'store']);
        $grupo->put('/{id:[0-9]+}', [EmpleadoController::class, 'update']);
        $grupo->patch('/{id:[0-9]+}/estado', [EmpleadoController::class, 'cambiarEstado']);
    })->add(new AuthMiddleware());
};
