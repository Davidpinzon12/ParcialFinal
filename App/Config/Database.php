<?php

declare(strict_types=1);

namespace App\Config;

use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * ── Conexión a MySQL mediante Eloquent ORM ──
 * Eloquent es el ORM de Laravel, pero se puede usar de forma independiente
 * (sin Laravel) gracias al paquete illuminate/database y su clase "Capsule".
 * Aquí se registra la conexión PROPIA de ms-auth (base de datos db_auth).
 * Los datos de conexión se leen del archivo .env; si no existen se usan los
 * valores por defecto de una instalación local de XAMPP (root sin contraseña).
 */
final class Database
{
    public static function boot(): void
    {
        $capsule = new Capsule();

        // ── Conexión propia del microservicio ──
        $capsule->addConnection(self::config('DB', 'db_auth'), 'default');

        // ── Activación global de Eloquent ──
        // setAsGlobal permite usar Capsule::connection() en cualquier parte y
        // bootEloquent habilita los modelos (Usuario::where(...), ->save(), etc.).
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
    }

    // ── Lectura de credenciales desde .env ──
    // $prefijo permite reutilizar la función para varias conexiones (DB_, AUTH_DB_...).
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
