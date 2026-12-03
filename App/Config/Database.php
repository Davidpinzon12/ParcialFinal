<?php

declare(strict_types=1);

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * ── Conexiones a MySQL mediante Eloquent ORM ──
 * ms-seguimiento registra TRES conexiones:
 *   - "default":       base de datos PROPIA (db_seguimiento): historial de cambios.
 *   - "auth":          db_auth, lectura de usuarios para validar el token y el
 *                      "usuario responsable" de cada seguimiento.
 *   - "incapacidades": db_incapacidades, para validar que la incapacidad exista y
 *                      para "Actualizar estado" (8.4.1) del registro de incapacidad.
 * Ningún microservicio llama a otro por HTTP: el único que habla con todos es el
 * frontend, tal como exige la arquitectura del enunciado.
 */
final class Database
{
    public static function boot(): void
    {
        $capsule = new Capsule();

        // ── Conexión propia del microservicio ──
        $capsule->addConnection(self::config('DB', 'db_seguimiento'), 'default');

        // ── Conexiones auxiliares ──
        $capsule->addConnection(self::config('AUTH_DB', 'db_auth'), 'auth');
        $capsule->addConnection(self::config('INCAPACIDADES_DB', 'db_incapacidades'), 'incapacidades');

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
