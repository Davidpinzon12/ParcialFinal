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
