<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "incapacidades" ──
 * Además de mapear la tabla, centraliza los catálogos (tipos y estados) y el
 * cálculo automático de días, para que el controlador no repita esa lógica.
 */
final class Incapacidad extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'incapacidades';

    protected $fillable = [
        'empleado_id', 'fecha_inicio', 'fecha_fin', 'tipo', 'diagnostico_general',
        'entidad_medica', 'observaciones', 'dias_incapacidad', 'estado',
    ];

    protected $casts = [
        'empleado_id'      => 'integer',
        'dias_incapacidad' => 'integer',
        'fecha_inicio'     => 'date:Y-m-d',
        'fecha_fin'        => 'date:Y-m-d',
    ];

    // ── Catálogo de tipos de incapacidad (valor en BD => etiqueta) ──
    public const TIPOS = [
        'enfermedad_general'   => 'Enfermedad general',
        'accidente_laboral'    => 'Accidente laboral',
        'licencia_medica'      => 'Licencia médica',
        'incapacidad_temporal' => 'Incapacidad temporal',
    ];

    // ── Catálogo de estados de incapacidad ──
    public const ESTADOS = [
        'registrada'  => 'Registrada',
        'en_revision' => 'En revisión',
        'aprobada'    => 'Aprobada',
        'rechazada'   => 'Rechazada',
        'finalizada'  => 'Finalizada',
    ];

    // ── Cálculo automático de días de incapacidad ──
    // Se cuentan ambos extremos: del 01 al 05 de junio son 5 días (diferencia + 1).
    public static function calcularDias(string $inicio, string $fin): int
    {
        return (new DateTimeImmutable($inicio))->diff(new DateTimeImmutable($fin))->days + 1;
    }

    // ── Formato de fechas de auditoría en el JSON ──
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
