<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "seguimientos" ──
 * Cada fila es una entrada del historial de una incapacidad: quién hizo el
 * cambio, cuándo, qué comentó y en qué estado quedó la incapacidad.
 */
final class Seguimiento extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'seguimientos';

    protected $fillable = ['incapacidad_id', 'fecha', 'comentario', 'estado', 'usuario_responsable'];

    protected $casts = [
        'incapacidad_id' => 'integer',
        'fecha'          => 'date:Y-m-d',
    ];

    // ── Estados válidos (los mismos de la incapacidad) ──
    public const ESTADOS = [
        'registrada'  => 'Registrada',
        'en_revision' => 'En revisión',
        'aprobada'    => 'Aprobada',
        'rechazada'   => 'Rechazada',
        'finalizada'  => 'Finalizada',
    ];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
