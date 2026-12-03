<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "empleados" ──
 */
final class Empleado extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'empleados';

    protected $fillable = [
        'nombres', 'apellidos', 'documento', 'correo', 'telefono',
        'cargo', 'area', 'fecha_ingreso', 'estado',
    ];

    protected $casts = ['fecha_ingreso' => 'date:Y-m-d'];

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
