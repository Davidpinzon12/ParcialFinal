<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo de solo lectura: empleados (conexión "empleados") ──
 */
final class Empleado extends Model
{
    // ── Conexión y tabla ──
    protected $connection = 'empleados';
    protected $table = 'empleados';
}
