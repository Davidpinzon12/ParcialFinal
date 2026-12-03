<?php

/**
 * ── Punto de entrada del microservicio (Front Controller) ──
 */

declare(strict_types=1);

use App\Config\Database;
use App\Config\ErrorHandler;
use App\Middleware\CorsMiddleware;
use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

// ── Carga de dependencias y variables de entorno ──
require __DIR__ . '/../vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Bogota');

// ── Conexión a la base de datos con Eloquent ORM ──
Database::boot();

// ── Creación de la aplicación Slim ──
$app = AppFactory::create();
$app->setBasePath($_ENV['APP_BASE_PATH'] ?? '');

// ── Middlewares globales ──
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
ErrorHandler::register($app);

// ── Registro de rutas (endpoints REST) ──
(require __DIR__ . '/../app/Routes/api.php')($app);

// ── CORS: permite que el frontend (otro puerto/origen) consuma la API ──
$app->add(new CorsMiddleware());

// ── Ejecución de la aplicación ──
$app->run();
