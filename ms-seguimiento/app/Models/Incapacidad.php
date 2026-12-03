<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo auxiliar: incapacidades (conexión "incapacidades") ──
 */
final class Incapacidad extends Model
{
    // ── Conexión y tabla ──
    protected $connection = 'incapacidades';
    protected $table = 'incapacidades';

    protected $fillable = ['estado'];

    protected $casts = [
        'empleado_id'      => 'integer',
        'dias_incapacidad' => 'integer',
        'fecha_inicio'     => 'date:Y-m-d',
        'fecha_fin'        => 'date:Y-m-d',
    ];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
