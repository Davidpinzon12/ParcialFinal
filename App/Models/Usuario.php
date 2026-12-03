<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo de solo lectura: usuarios (conexión "auth") ──
 * Este modelo NO pertenece a ms-seguimiento: apunta a la tabla usuarios de db_auth
 * a través de la conexión "auth". Solo lo usa AuthMiddleware para comprobar que el
 * token exista y que la sesión esté activa, y SeguimientoController para validar
 * que el "usuario responsable" exista y esté activo. Nunca se modifica desde aquí.
 */
final class Usuario extends Model
{
    // ── Conexión y tabla ──
    protected $connection = 'auth';
    protected $table = 'usuarios';

    protected $hidden = ['contrasena', 'token'];
    protected $casts = ['sesion_activa' => 'boolean'];
}
