<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "empleados" ──
 * Representa a cada empleado de la empresa. Gracias a Eloquent las consultas se
 * escriben en PHP, por ejemplo Empleado::where('area', 'Tecnologia')->get().
 */
final class Empleado extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'empleados';

    // Columnas que se pueden asignar con Empleado::create([...]) o ->fill([...]).
    protected $fillable = [
        'nombres', 'apellidos', 'documento', 'correo', 'telefono',
        'cargo', 'area', 'fecha_ingreso', 'estado',
    ];

    // 'date:Y-m-d' hace que la fecha se envíe en el JSON como "2024-01-15".
    protected $casts = ['fecha_ingreso' => 'date:Y-m-d'];

    // $appends agrega al JSON un campo calculado que no existe en la tabla.
    protected $appends = ['nombre_completo'];

    // ── Campo calculado: nombre completo ──
    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }

    // ── Formato de fechas de auditoría en el JSON ──
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
