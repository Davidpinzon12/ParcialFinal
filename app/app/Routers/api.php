<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Helpers\JsonResponse;
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * ── Definición de rutas (endpoints) de ms-auth ──
 * Este archivo devuelve una función que recibe la aplicación Slim y registra
 * cada endpoint asociándolo a un método del controlador.
 *   Método  Ruta            Protegida  Descripción
 *   GET     /               No         Estado del servicio
 *   POST    /auth/login     No         Inicio de sesión
 *   POST    /auth/logout    Sí         Cierre de sesión
 *   GET     /auth/validar   Sí         Validar sesión activa
 * "Protegida" significa que pasa primero por AuthMiddleware (requiere token).
 */
return function (App $app): void {
    // ── Estado del servicio (verificación rápida) ──
    $app->get('/', function (Request $request, Response $response): Response {
        return JsonResponse::success($response, 'ms-auth en funcionamiento', [
            'servicio' => 'ms-auth',
            'version'  => '1.0.0',
        ]);
    });

    // ── Grupo /auth ──
    $app->group('/auth', function (RouteCollectorProxy $grupo): void {
        $grupo->post('/login', [AuthController::class, 'login']);
        // ->add(new AuthMiddleware()) aplica la validación de token solo a esa ruta.
        $grupo->post('/logout', [AuthController::class, 'logout'])->add(new AuthMiddleware());
        $grupo->get('/validar', [AuthController::class, 'validar'])->add(new AuthMiddleware());
    });
};
