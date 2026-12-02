<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo de solo lectura: empleados (conexión "empleados") ──
 * Apunta a la tabla empleados de db_empleados. Se usa únicamente para:
 *   - Validar que el empleado de una incapacidad exista y esté activo.
 *   - Permitir la búsqueda de incapacidades por nombre o documento del empleado.
 * Nunca se escriben datos desde este microservicio.
 */
final class Empleado extends Model
{
    // ── Conexión y tabla ──
    protected $connection = 'empleados';
    protected $table = 'empleados';
}
