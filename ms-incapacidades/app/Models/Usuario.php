<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo de solo lectura: usuarios (conexión "auth") ──
 */
final class Usuario extends Model
{
    // ── Conexión y tabla ──
    protected $connection = 'auth';
    protected $table = 'usuarios';

    protected $hidden = ['contrasena', 'token'];
    protected $casts = ['sesion_activa' => 'boolean'];
}
