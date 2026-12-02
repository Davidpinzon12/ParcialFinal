<?php

declare(strict_types=1);

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * ── Conexiones a MySQL mediante Eloquent ORM ──
 * ms-incapacidades registra TRES conexiones:
 *   - "default":   base de datos PROPIA (db_incapacidades): lectura y escritura.
 *   - "auth":      db_auth, SOLO lectura de usuarios para validar el token.
 *   - "empleados": db_empleados, SOLO lectura para cumplir la validación
 *                  obligatoria "Validar existencia del empleado".
 * Como el enunciado prohíbe la comunicación entre microservicios, estas
 * validaciones se resuelven con conexiones de lectura y no con llamadas HTTP.
 */
final class Database
{
    public static function boot(): void
    {
        $capsule = new Capsule();

        // ── Conexión propia del microservicio ──
        $capsule->addConnection(self::config('DB', 'db_incapacidades'), 'default');

        // ── Conexiones de solo lectura ──
        $capsule->addConnection(self::config('AUTH_DB', 'db_auth'), 'auth');
        $capsule->addConnection(self::config('EMPLEADOS_DB', 'db_empleados'), 'empleados');

        // ── Activación global de Eloquent ──
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }

    // ── Lectura de credenciales desde .env ──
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