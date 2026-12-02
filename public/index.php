<?php

/**
 * ── Punto de entrada del microservicio (Front Controller) ──
 * Este es el ÚNICO archivo PHP expuesto públicamente. Todas las peticiones HTTP
 * llegan aquí y Slim Framework decide qué controlador las atiende.
 * Orden de arranque:
 *   1. Autoload de Composer: carga Slim, Eloquent, Dotenv y nuestras clases App\*.
 *   2. Variables de entorno desde el archivo .env (credenciales de MySQL, etc.).
 *   3. Conexión de Eloquent ORM a MySQL.
 *   4. Creación de la aplicación Slim, registro de middlewares y rutas.
 *   5. app->run(): atiende la petición y devuelve la respuesta JSON.
 */

declare(strict_types=1);

use App\Config\Database;
use App\Config\ErrorHandler;
use App\Middleware\CorsMiddleware;
use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

// ── Carga de dependencias y variables de entorno ──
require __DIR__ . '/../vendor/autoload.php';

// safeLoad() no lanza error si el archivo .env no existe: en ese caso se usan
// los valores por defecto definidos en las clases de configuración.
Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Bogota');

// ── Conexión a la base de datos con Eloquent ORM ──
Database::boot();

// ── Creación de la aplicación Slim ──
$app = AppFactory::create();
// APP_BASE_PATH solo se usa si el servicio se publica dentro de una subcarpeta
// (por ejemplo con Apache: http://localhost/ms-auth/public). Con el servidor
// integrado de PHP se deja vacío.
$app->setBasePath($_ENV['APP_BASE_PATH'] ?? '');

// ── Middlewares globales ──
// - addBodyParsingMiddleware: convierte el JSON recibido en un arreglo PHP
//   accesible con $request->getParsedBody().
// - addRoutingMiddleware: identifica qué ruta coincide con la URL solicitada.
// - ErrorHandler::register: transforma cualquier error en una respuesta JSON uniforme.
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
ErrorHandler::register($app);

// ── Registro de rutas (endpoints REST) ──
(require __DIR__ . '/../app/Routes/api.php')($app);

// ── CORS: permite que el frontend (otro puerto/origen) consuma la API ──
// En Slim el ÚLTIMO middleware agregado es el PRIMERO en ejecutarse. Se agrega al
// final para que las cabeceras CORS se apliquen incluso a las respuestas de error.
$app->add(new CorsMiddleware());

// ── Ejecución de la aplicación ──
$app->run();
