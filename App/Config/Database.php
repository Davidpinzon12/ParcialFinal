<?php

declare(strict_types=1);

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * ── Conexiones a MySQL mediante Eloquent ORM ──
 * ms-empleados registra DOS conexiones:
 *   - "default": su base de datos PROPIA (db_empleados), donde lee y escribe empleados.
 *   - "auth":    la base de datos de autenticación (db_auth), usada SOLO para leer
 *                la tabla usuarios y validar el token de sesión (requerimiento 8.1.3).
 * El enunciado prohíbe la comunicación entre microservicios (HTTP, colas, eventos),
 * por eso la validación del token se hace consultando directamente la tabla de
 * sesiones en modo lectura, sin llamar a ms-auth.
 */
final class Database
{
    public static function boot(): void
    {
        $capsule = new Capsule();

        // ── Conexión propia del microservicio ──
        $capsule->addConnection(self::config('DB', 'db_empleados'), 'default');

        // ── Conexión de solo lectura para validar sesiones ──
        $capsule->addConnection(self::config('AUTH_DB', 'db_auth'), 'auth');

        // ── Activación global de Eloquent ──
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }

    // ── Lectura de credenciales desde .env ──
    // $prefijo permite reutilizar la función: DB_HOST, AUTH_DB_HOST, etc.
    private static function config(string $prefijo, string $baseDatosPorDefecto): array
    {
        return [
            'driver'    => 'mysql',
            'host'      => $_ENV["{$prefijo}_HOST"] ?? '127.0.0.1',
            'port'      => $_ENV["{$prefijo}_PORT"] ?? '3306',
            'database'  => $_ENV["{$prefijo}_DATABASE"] ?? $baseDatosPorDefecto,
            'username'  => $_ENV["{$prefijo}_USERNAME"] ?? 'root',
            'password'  => $_ENV["{$prefijo}_PASSWORD"] ?? '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ];
    }
}